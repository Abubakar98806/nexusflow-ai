<?php

namespace App\Repositories\Eloquent;

use App\Models\KnowledgeChunk;
use App\Repositories\Contracts\KnowledgeChunkRepositoryInterface;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KnowledgeChunkRepository implements KnowledgeChunkRepositoryInterface
{
    private const INSERT_BATCH = 100;

    public function count(): int
    {
        return KnowledgeChunk::query()->count();
    }

    public function averageTermCount(): float
    {
        return (float) KnowledgeChunk::query()->avg('term_count');
    }

    /**
     * Uses JSON functions that MySQL 8, TiDB and SQLite all provide.
     */
    public function withAnyTerm(array $terms): Collection
    {
        return KnowledgeChunk::query()
            ->select(['id', 'document_id', 'chunk_index', 'keywords_json', 'term_count'])
            ->where(function (Builder $query) use ($terms): void {
                foreach ($terms as $term) {
                    $query->orWhereJsonContainsKey("keywords_json->{$term}");
                }
            })
            ->get();
    }

    public function contents(array $ids): Collection
    {
        return KnowledgeChunk::query()->whereKey($ids)->pluck('content', 'id');
    }

    public function insert(array $rows): void
    {
        foreach (array_chunk($rows, self::INSERT_BATCH) as $batch) {
            KnowledgeChunk::query()->insert($batch);
        }
    }
}
