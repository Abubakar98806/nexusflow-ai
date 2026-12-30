<?php

namespace App\Http\Controllers\Api;

use App\Actions\AskKnowledgeBase;
use App\Http\Controllers\Controller;
use App\Http\Requests\AskRequest;
use App\Models\AiConversation;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AskController extends Controller
{
    public function __invoke(AskRequest $request, AskKnowledgeBase $askKnowledgeBase): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $conversationId = $request->validated('conversation_id');

        // People continue only their own conversations.
        $conversation = $conversationId
            ? AiConversation::query()->where('user_id', $user->getKey())->findOrFail($conversationId)
            : null;

        ['message' => $message, 'grounded' => $grounded] = $askKnowledgeBase->handle(
            $user,
            trim($request->validated('question')),
            $conversation,
        );

        return response()->json([
            'conversation_id' => $message->conversation_id,
            'conversation_status' => $message->conversation->status->value,
            'message_id' => $message->getKey(),
            'answer' => $message->content,
            'grounded' => $grounded,
            'citations' => $message->citations_json,
            'confidence_score' => $message->confidence_score,
            'latency_ms' => $message->latency_ms,
            'provider' => $message->provider,
            'model' => $message->model,
            'usage' => [
                'prompt_tokens' => $message->prompt_tokens,
                'completion_tokens' => $message->completion_tokens,
                'total_tokens' => $message->prompt_tokens + $message->completion_tokens,
            ],
        ]);
    }
}
