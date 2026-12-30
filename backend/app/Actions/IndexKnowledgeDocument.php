<?php

namespace App\Actions;

use App\Enums\KnowledgeStatus;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Services\Knowledge\DocumentChunker;
use App\Services\Knowledge\TextAnalyzer;
use Illuminate\Support\Facades\DB;

/**
 * Stores a document in the active workspace and indexes it into searchable chunks.
 */
class IndexKnowledgeDocument
{
    private const INSERT_BATCH = 100;

    public function __construct(
        private DocumentChunker $chunker,
        private TextAnalyzer $analyzer,
    ) {}

    public function handle(string $title, string $category, string $content, ?User $author = null): KnowledgeDocument
    {
        $passages = $this->chunker->chunk($content, (int) config('nexusflow.knowledge.chunk_characters'));

        return DB::transaction(function () use ($title, $category, $passages, $author): KnowledgeDocument {
            $document = KnowledgeDocument::query()->create([
                'created_by' => $author?->getKey(),
                'title' => $title,
                'category' => $category,
                'status' => KnowledgeStatus::Processing,
            ]);

            $rows = [];

            foreach ($passages as $index => $passage) {
                $terms = $this->analyzer->terms($passage);

                $rows[] = [
                    'workspace_id' => $document->workspace_id,
                    'document_id' => $document->getKey(),
                    'chunk_index' => $index,
                    'content' => $passage,
                    'keywords_json' => json_encode(array_count_values($terms), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'term_count' => count($terms),
                    'token_count' => $this->analyzer->tokenCount($passage),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($rows, self::INSERT_BATCH) as $batch) {
                KnowledgeChunk::query()->insert($batch);
            }

            $document->update([
                'status' => KnowledgeStatus::Indexed,
                'token_count' => array_sum(array_column($rows, 'token_count')),
            ]);

            return $document;
        });
    }
}
