<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListConversationsRequest;
use App\Http\Resources\ConversationResource;
use App\Services\Ai\ConversationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * People read back only their own conversations, as they continue only their own.
 */
class ConversationController extends Controller
{
    public function __construct(private ConversationService $conversations) {}

    /**
     * Latest activity first, without the messages.
     */
    public function index(ListConversationsRequest $request): AnonymousResourceCollection
    {
        return ConversationResource::collection(
            $this->conversations->list($request->user(), $request->validated())->withQueryString(),
        );
    }

    public function show(Request $request, int $conversation): ConversationResource
    {
        return ConversationResource::make($this->conversations->find($request->user(), $conversation));
    }
}
