<?php

namespace App\Actions;

use App\Enums\ConversationStatus;
use App\Enums\MessageRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\Ai\AnswerEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Answers a question and records both sides of the exchange. Without a
 * conversation a new one is started.
 */
class AskKnowledgeBase
{
    public function __construct(private AnswerEngine $engine) {}

    /**
     * @return array{message: AiMessage, grounded: bool}
     */
    public function handle(User $user, string $question, ?AiConversation $conversation = null): array
    {
        $askedAt = now();
        $answer = $this->engine->answer($question, $conversation ? $this->history($conversation) : []);

        $message = DB::transaction(function () use ($user, $question, $conversation, $askedAt, $answer): AiMessage {
            $status = $answer->grounded ? ConversationStatus::Resolved : ConversationStatus::Escalated;

            if ($conversation === null) {
                $conversation = AiConversation::query()->create([
                    'user_id' => $user->getKey(),
                    'title' => Str::limit($question, 150),
                    'status' => $status,
                ]);
            } else {
                // Once handed over, a conversation stays with a person.
                if ($status === ConversationStatus::Escalated) {
                    $conversation->status = $status;
                }

                // Also when nothing else changed: conversations are listed by latest activity.
                $conversation->touch();
            }

            $conversation->messages()->create([
                'workspace_id' => $conversation->workspace_id,
                'role' => MessageRole::User,
                'content' => $question,
                'created_at' => $askedAt,
            ]);

            return $conversation->messages()->create([
                'workspace_id' => $conversation->workspace_id,
                'role' => MessageRole::Assistant,
                'content' => $answer->text,
                'citations_json' => $answer->citations,
                'confidence_score' => $answer->confidence,
                'latency_ms' => $answer->latencyMs,
                'provider' => $answer->provider,
                'model' => $answer->model,
                'prompt_tokens' => $answer->promptTokens,
                'completion_tokens' => $answer->completionTokens,
                'created_at' => now()->max($askedAt->copy()->addMicrosecond()),
            ])->setRelation('conversation', $conversation);
        });

        return ['message' => $message, 'grounded' => $answer->grounded];
    }

    /**
     * @return list<array{role: 'user'|'assistant', content: string}>
     */
    private function history(AiConversation $conversation): array
    {
        return $conversation->messages()
            ->latest('created_at')
            ->limit((int) config('nexusflow.ai.history_messages'))
            ->get(['id', 'role', 'content', 'created_at'])
            ->reverse()
            ->map(fn (AiMessage $message): array => ['role' => $message->role->value, 'content' => $message->content])
            ->values()
            ->all();
    }
}
