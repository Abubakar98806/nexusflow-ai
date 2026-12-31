<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\KnowledgeChunk;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class KnowledgeTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        $this->signIn($this->member($this->workspace));
    }

    public function test_text_is_split_into_indexed_chunks(): void
    {
        $response = $this->postJson('/api/knowledge', [
            'title' => 'Returns',
            'category' => 'Policy',
            'content' => "# Returns\n\n## Window\n\nReturns are accepted within 30 days.\n\n## Condition\n\nItems must be unused.",
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'indexed')
            ->assertJsonPath('data.chunk_count', 2);

        $chunks = KnowledgeChunk::query()->where('document_id', $response->json('data.id'))->orderBy('chunk_index')->get();
        $this->assertSame([0, 1], $chunks->pluck('chunk_index')->all());
        $this->assertSame("# Returns › Window\n\nReturns are accepted within 30 days.", $chunks[0]->content);
        $this->assertSame(1, $chunks[0]->keywords_json['30']);
        $this->assertSame($chunks->sum('token_count'), $response->json('data.token_count'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'knowledge.created', 'workspace_id' => $this->workspace->id]);
    }

    public function test_a_markdown_file_can_be_uploaded(): void
    {
        $this->post('/api/knowledge', [
            'title' => 'Opening hours',
            'category' => 'Support',
            'file' => UploadedFile::fake()->createWithContent('hours.md', "\u{FEFF}# Hours\n\nWe are open from 9 to 5."),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.chunk_count', 1);

        $this->assertStringStartsWith('# Hours', KnowledgeChunk::query()->value('content'));
    }

    public function test_a_pdf_is_split_at_its_headings(): void
    {
        $document = $this->upload(base_path('tests/Fixtures/returns-guide.pdf'), 'returns.pdf')->assertCreated()->assertJsonPath('data.chunk_count', 6)->json('data.id');

        $chunks = KnowledgeChunk::query()->where('document_id', $document)->orderBy('chunk_index')->pluck('content');
        $this->assertStringStartsWith("# Returns and Reverse Logistics Guide\n\nThis guide explains", $chunks[0]);
        $this->assertSame("# Return times\n\nService Pickup Back at the shipper\nStandard return Within 2 business days 3 to 5 business days\nExpress return Same day before 14:00 Next business day", $chunks[3]);

        $this->postJson('/api/ai/ask', ['question' => 'How long is the inspection report of returned goods kept?'])
            ->assertJsonPath('grounded', true)
            ->assertJsonPath('citations.0.document_id', $document)
            ->assertJsonPath('citations.0.chunk_index', 4);
    }

    public function test_a_word_file_keeps_its_headings_lists_and_tables(): void
    {
        $paragraph = fn (string $text, string $properties = ''): string => "<w:p><w:pPr>{$properties}</w:pPr><w:r><w:t>{$text}</w:t></w:r></w:p>";
        $row = fn (string ...$cells): string => '<w:tr>'.implode('', array_map(fn (string $cell): string => "<w:tc>{$paragraph($cell)}</w:tc>", $cells)).'</w:tr>';
        $file = $this->wordFile(
            $paragraph('Pickup Zones', '<w:pStyle w:val="Title"/>')
            .$paragraph('Prices', '<w:pStyle w:val="Heading2"/>')
            .'<w:tbl>'.$row('Zone', 'Price').$row('Local', '$25').'</w:tbl>'
            .$paragraph('Rules', '<w:pStyle w:val="Heading2"/>')
            .$paragraph('Book before noon.', '<w:numPr/>')
            .$paragraph('Bring a pallet jack.', '<w:numPr/>'),
        );

        $this->upload($file, 'zones.docx')->assertCreated();

        $this->assertSame(
            ["# Pickup Zones › Prices\n\n| Zone | Price |\n| --- | --- |\n| Local | $25 |", "# Pickup Zones › Rules\n\n- Book before noon.\n- Bring a pallet jack."],
            KnowledgeChunk::query()->orderBy('chunk_index')->pluck('content')->all(),
        );
    }

    public function test_files_without_readable_text_are_explained(): void
    {
        $this->upload($this->temporaryFile('no pdf at all'), 'broken.pdf')->assertJsonValidationErrors(['file' => 'This PDF could not be read']);
        $this->upload($this->temporaryFile('no zip at all'), 'broken.docx')->assertJsonValidationErrors(['file' => 'could not be opened']);
        $this->upload($this->wordFile(''), 'empty.docx')->assertJsonValidationErrors(['file' => 'holds no text']);
        // Entities could read files of the server.
        $this->upload($this->wordFile('<w:p/>', '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>'), 'entity.docx')->assertJsonValidationErrors(['file' => 'could not be read']);

        $this->assertDatabaseCount('knowledge_documents', 0);
    }

    public function test_unusable_uploads_are_rejected(): void
    {
        $base = ['title' => 'Document', 'category' => 'Support'];

        $this->postJson('/api/knowledge', $base)->assertJsonValidationErrors(['content', 'file']);
        $this->postJson('/api/knowledge', [...$base, 'content' => "  \n "])->assertJsonValidationErrors('content');

        foreach (['tool.exe' => 'text', 'binary.txt' => "\xFF\xFE\x00\x01", 'empty.md' => " \n"] as $name => $content) {
            $this->post('/api/knowledge', [...$base, 'file' => UploadedFile::fake()->createWithContent($name, $content)], ['Accept' => 'application/json'])
                ->assertJsonValidationErrors('file');
        }

        $this->assertDatabaseCount('knowledge_documents', 0);
    }

    public function test_documents_are_listed_with_filters(): void
    {
        $this->indexDocument($this->workspace, 'Refund Policy', 'Refunds take five days.');
        $this->indexDocument($this->workspace, '100% Guarantee', 'We stand behind our work.');

        $this->getJson('/api/knowledge')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'title', 'category', 'status', 'token_count', 'chunk_count', 'updated_at']], 'meta' => ['total']]);
        $this->getJson('/api/knowledge?search=refund')->assertJsonCount(1, 'data');
        $this->getJson('/api/knowledge?search=0%25')->assertJsonCount(1, 'data');
        $this->getJson('/api/knowledge?category=Billing')->assertJsonCount(0, 'data');
    }

    public function test_a_document_is_read_with_the_text_of_its_passages(): void
    {
        $document = $this->indexDocument($this->workspace, 'Returns', "# Returns\n\n## Window\n\nReturns are accepted within 30 days.\n\n## Condition\n\nItems must be unused.");

        $this->signIn($this->member($this->workspace, UserRole::Viewer));

        $this->getJson("/api/knowledge/{$document->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Returns')
            ->assertJsonPath('data.chunk_count', 2)
            ->assertJsonPath('data.chunks.*.chunk_index', [0, 1])
            ->assertJsonPath('data.chunks.0.content', "# Returns › Window\n\nReturns are accepted within 30 days.")
            ->assertJsonMissingPath('data.chunks.0.keywords_json');
        $this->getJson('/api/knowledge')->assertJsonMissingPath('data.0.chunks');
        $this->getJson('/api/knowledge/999999')->assertNotFound();
    }

    public function test_deleting_a_document_removes_it_from_answers(): void
    {
        $document = $this->indexDocument($this->workspace, 'Refund Policy', 'Refunds are paid within five days.');
        $ask = fn () => $this->postJson('/api/ai/ask', ['question' => 'When are refunds paid?'])->assertOk();

        $ask()->assertJsonPath('grounded', true);
        $this->deleteJson("/api/knowledge/{$document->id}")->assertNoContent();
        $ask()->assertJsonPath('grounded', false);

        $this->assertDatabaseCount('knowledge_chunks', 0);
        $this->assertDatabaseHas('audit_logs', ['event' => 'knowledge.deleted']);
    }

    public function test_agents_can_add_but_not_delete_documents(): void
    {
        $document = $this->indexDocument($this->workspace, 'Refund Policy', 'Refunds are paid within five days.');

        $this->signIn($this->member($this->workspace, UserRole::Agent));
        $this->postJson('/api/knowledge', ['title' => 'Notes', 'category' => 'Support', 'content' => 'Call back within a day.'])->assertCreated();
        $this->deleteJson("/api/knowledge/{$document->id}")->assertForbidden();
    }

    private function upload(string $path, string $name): TestResponse
    {
        return $this->post(
            '/api/knowledge',
            ['title' => 'Document', 'category' => 'Support', 'file' => new UploadedFile($path, $name, test: true)],
            ['Accept' => 'application/json'],
        );
    }

    private function wordFile(string $body, string $doctype = ''): string
    {
        $path = $this->temporaryFile('');
        $archive = new ZipArchive;
        $archive->open($path, ZipArchive::OVERWRITE);
        $archive->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?>'.$doctype
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>');
        $archive->close();

        return $path;
    }

    private function temporaryFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }
}
