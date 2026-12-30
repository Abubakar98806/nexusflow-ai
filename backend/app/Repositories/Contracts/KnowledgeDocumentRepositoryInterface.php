<?php

namespace App\Repositories\Contracts;

use App\Models\KnowledgeDocument;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Limited to the current workspace.
 */
interface KnowledgeDocumentRepositoryInterface
{
    /**
     * Latest change first, with the author and the number of passages.
     *
     * @param  array{search?: string|null, category?: string|null}  $filters
     * @return LengthAwarePaginator<int, KnowledgeDocument>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Loads the author and the number of passages.
     */
    public function loadSummary(KnowledgeDocument $document): KnowledgeDocument;

    /**
     * As loadSummary(), with the text of the passages in reading order.
     */
    public function loadDetail(KnowledgeDocument $document): KnowledgeDocument;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, string> Document id => title.
     */
    public function titles(array $ids): Collection;

    public function count(): int;

    public function tokenTotal(): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): KnowledgeDocument;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(KnowledgeDocument $document, array $attributes): void;

    /**
     * Deletes the document and its passages.
     */
    public function delete(KnowledgeDocument $document): void;
}
