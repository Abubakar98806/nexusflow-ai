<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListKnowledgeRequest;
use App\Http\Requests\StoreKnowledgeRequest;
use App\Http\Resources\KnowledgeDocumentResource;
use App\Models\KnowledgeDocument;
use App\Services\Knowledge\KnowledgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class KnowledgeController extends Controller
{
    public function __construct(private KnowledgeService $knowledge) {}

    public function index(ListKnowledgeRequest $request): AnonymousResourceCollection
    {
        return KnowledgeDocumentResource::collection($this->knowledge->list($request->validated())->withQueryString());
    }

    /**
     * The document with the text of its passages, in reading order.
     */
    public function show(KnowledgeDocument $document): KnowledgeDocumentResource
    {
        return KnowledgeDocumentResource::make($this->knowledge->detail($document));
    }

    public function store(StoreKnowledgeRequest $request): JsonResponse
    {
        $document = $this->knowledge->create(
            $request->validated('title'),
            $request->validated('category'),
            $request->text(),
            $request->user(),
        );

        return KnowledgeDocumentResource::make($document)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(Request $request, KnowledgeDocument $document): Response
    {
        $this->knowledge->delete($document, $request->user());

        return response()->noContent();
    }
}
