<?php

namespace App\Repositories\Eloquent;

use App\Models\KnowledgeDocument;
use App\Repositories\Contracts\KnowledgeDocumentRepositoryInterface;
use App\Support\TextSearch;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class KnowledgeDocumentRepository implements KnowledgeDocumentRepositoryInterface
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return KnowledgeDocument::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => TextSearch::apply($query, ['title'], $search))
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->with('author:id,name')
            ->withCount('chunks')
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function loadSummary(KnowledgeDocument $document): KnowledgeDocument
    {
        return $document->load('author:id,name')->loadCount('chunks');
    }

    public function loadDetail(KnowledgeDocument $document): KnowledgeDocument
    {
        return $document->load([
            'author:id,name',
            'chunks' => fn ($query) => $query
                ->select(['id', 'document_id', 'chunk_index', 'content', 'token_count'])
                ->orderBy('chunk_index'),
        ])->loadCount('chunks');
    }

    public function titles(array $ids): Collection
    {
        return KnowledgeDocument::query()->whereKey($ids)->pluck('title', 'id');
    }

    public function count(): int
    {
        return KnowledgeDocument::query()->count();
    }

    public function tokenTotal(): int
    {
        return (int) KnowledgeDocument::query()->sum('token_count');
    }

    public function create(array $attributes): KnowledgeDocument
    {
        return KnowledgeDocument::query()->create($attributes);
    }

    public function update(KnowledgeDocument $document, array $attributes): void
    {
        $document->fill($attributes)->save();
    }

    public function delete(KnowledgeDocument $document): void
    {
        // Explicit, so passages are gone even where foreign keys are not enforced.
        $document->chunks()->delete();
        $document->delete();
    }
}
