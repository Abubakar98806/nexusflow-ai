<?php

namespace App\Http\Controllers\Api;

use App\Actions\IndexKnowledgeDocument;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKnowledgeRequest;
use App\Http\Resources\KnowledgeDocumentResource;
use App\Models\AuditLog;
use App\Models\KnowledgeDocument;
use App\Support\TextSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class KnowledgeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $documents = KnowledgeDocument::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => TextSearch::apply($query, ['title'], $search))
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->with('author:id,name')
            ->withCount('chunks')
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return KnowledgeDocumentResource::collection($documents);
    }

    /**
     * The document with the text of its passages, in reading order.
     */
    public function show(KnowledgeDocument $document): KnowledgeDocumentResource
    {
        $document->load([
            'author:id,name',
            'chunks' => fn ($query) => $query
                ->select(['id', 'document_id', 'chunk_index', 'content', 'token_count'])
                ->orderBy('chunk_index'),
        ])->loadCount('chunks');

        return KnowledgeDocumentResource::make($document);
    }

    public function store(StoreKnowledgeRequest $request, IndexKnowledgeDocument $indexDocument): JsonResponse
    {
        $document = $indexDocument->handle(
            $request->validated('title'),
            $request->validated('category'),
            $request->text(),
            $request->user(),
        );

        AuditLog::record('knowledge.created', $request->user(), $request, [
            'document_id' => $document->getKey(),
            'title' => $document->title,
        ], workspaceId: $document->workspace_id);

        return KnowledgeDocumentResource::make($document->load('author:id,name')->loadCount('chunks'))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(Request $request, KnowledgeDocument $document): Response
    {
        DB::transaction(function () use ($request, $document): void {
            // Explicit, so passages are gone even where foreign keys are not enforced.
            $document->chunks()->delete();
            $document->delete();

            AuditLog::record('knowledge.deleted', $request->user(), $request, [
                'document_id' => $document->getKey(),
                'title' => $document->title,
            ], workspaceId: $document->workspace_id);
        });

        return response()->noContent();
    }
}
