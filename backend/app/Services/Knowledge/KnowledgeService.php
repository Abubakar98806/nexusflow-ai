<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Repositories\Contracts\KnowledgeDocumentRepositoryInterface;
use App\Services\Audit\AuditService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * The documents of the current workspace.
 */
class KnowledgeService
{
    private const PER_PAGE = 25;

    public function __construct(
        private KnowledgeDocumentRepositoryInterface $documents,
        private DocumentIndexer $indexer,
        private AuditService $audit,
    ) {}

    /**
     * @param  array{search?: string|null, category?: string|null, per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, KnowledgeDocument>
     */
    public function list(array $filters): LengthAwarePaginator
    {
        return $this->documents->paginate($filters, $filters['per_page'] ?? self::PER_PAGE);
    }

    /**
     * The document with the text of its passages, in reading order.
     */
    public function detail(KnowledgeDocument $document): KnowledgeDocument
    {
        return $this->documents->loadDetail($document);
    }

    public function create(string $title, string $category, string $content, User $author): KnowledgeDocument
    {
        $document = $this->indexer->index($title, $category, $content, $author);

        $this->record('knowledge.created', $author, $document);

        return $this->documents->loadSummary($document);
    }

    public function delete(KnowledgeDocument $document, User $actor): void
    {
        DB::transaction(function () use ($document, $actor): void {
            $this->documents->delete($document);
            $this->record('knowledge.deleted', $actor, $document);
        });
    }

    private function record(string $event, User $actor, KnowledgeDocument $document): void
    {
        $this->audit->record($event, $actor, [
            'document_id' => $document->getKey(),
            'title' => $document->title,
        ], workspaceId: $document->workspace_id);
    }
}
