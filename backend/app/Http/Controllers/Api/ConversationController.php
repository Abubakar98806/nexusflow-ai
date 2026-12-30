<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Models\AiConversation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * People read back only their own conversations, as they continue only their own.
 */
class ConversationController extends Controller
{
    /**
     * Latest activity first, without the messages.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $conversations = AiConversation::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return ConversationResource::collection($conversations);
    }

    public function show(Request $request, int $conversation): ConversationResource
    {
        $record = AiConversation::query()
            ->where('user_id', $request->user()->getKey())
            ->with(['messages' => fn ($query) => $query->orderBy('created_at')->orderBy('id')])
            ->findOrFail($conversation);

        return ConversationResource::make($record);
    }
}
