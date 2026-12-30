<?php

namespace Tests\Unit;

use App\Services\Knowledge\DocumentChunker;
use App\Services\Knowledge\TextAnalyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TextAnalyzerTest extends TestCase
{
    /**
     * @return list<list<string>>
     */
    public static function wordFamilies(): array
    {
        return [
            ['refund', 'refunds', 'refunded', 'refunding'],
            ['policy', 'policies'],
            ['escalate', 'escalates', 'escalated', 'escalation'],
            ['ship', 'shipped', 'shipping'],
            ['process', 'processes', 'processed', 'processing'],
            ['guarantee', 'guaranteed'],
        ];
    }

    #[DataProvider('wordFamilies')]
    public function test_word_forms_share_a_stem(string ...$words): void
    {
        $analyzer = new TextAnalyzer;

        $this->assertCount(1, array_unique(array_map($analyzer->stem(...), $words)), implode(', ', $words));
    }

    public function test_terms_keep_numbers_and_drop_filler_words(): void
    {
        $this->assertSame(['uptim', '99.9', '1,200', 'kg'], (new TextAnalyzer)->terms('What is the uptime? 99.9% and 1,200 kg'));
    }

    public function test_statements_read_lists_tables_and_sentences(): void
    {
        $markdown = "# Title\n\nFirst sentence. Second **bold** one.\n\n- Item [link](https://example.com)\n\n| Level | Reply |\n| --- | --- |\n| High | 1 hour |";

        $this->assertSame(
            ['First sentence.', 'Second bold one.', 'Item link', 'High – Reply: 1 hour'],
            (new TextAnalyzer)->statements($markdown),
        );
    }

    public function test_long_documents_are_split_without_losing_text(): void
    {
        $chunker = new DocumentChunker(new TextAnalyzer);
        $paragraph = implode(' ', array_map(fn (int $number): string => "Sentence number {$number} explains a rule.", range(1, 80)));
        $unbroken = str_repeat('x', 1000);

        $chunks = $chunker->chunk("# Rules\n\n{$paragraph}\n\n{$unbroken}", 300);

        foreach ($chunks as $chunk) {
            $this->assertStringStartsWith("# Rules\n\n", $chunk);
            $this->assertLessThanOrEqual(300 + strlen("# Rules\n\n"), mb_strlen($chunk));
        }

        $text = implode(' ', array_map(fn (string $chunk): string => substr($chunk, strlen("# Rules\n\n")), $chunks));
        $this->assertStringContainsString('Sentence number 80 explains a rule.', $text);
        $this->assertSame(1000, substr_count(preg_replace('/\bexplains\b/', '', $text), 'x'));
        $this->assertSame(['# Only a heading'], $chunker->chunk('# Only a heading', 300));
    }
}
