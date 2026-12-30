<?php

namespace App\Repositories\Contracts;

use App\Models\KnowledgeChunk;
use Illuminate\Support\Collection;

/**
 * The searchable passages of the current workspace.
 */
interface KnowledgeChunkRepositoryInterface
{
    public function count(): int;

    public function averageTermCount(): float;

    /**
     * Passages holding at least one of the terms, without their text.
     *
     * @param  list<string>  $terms
     * @return Collection<int, KnowledgeChunk>
     */
    public function withAnyTerm(array $terms): Collection;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, string> Passage id => text.
     */
    public function contents(array $ids): Collection;

    /**
     * Inserts complete rows in bulk: no model events, so workspace_id must be set.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function insert(array $rows): void;
}
