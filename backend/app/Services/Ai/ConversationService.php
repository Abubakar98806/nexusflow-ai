<?php

namespace App\Services\Ai;

use App\Enums\ConversationStatus;
use App\Enums\MessageRole;
use App\Enums\TriggerType;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Repositories\Contracts\AiConversationRepositoryInterface;
use App\Repositories\Contracts\AiMessageRepositoryInterface;
use App\Services\Workflows\AutomationService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Conversations with the assistant. People read back and continue only their own.
 */
class ConversationService
{
    private const PER_PAGE = 25;

    public function __construct(
        private AiConversationRepositoryInterface $conversations,
        private AiMessageRepositoryInterface $messages,
        private AnswerEngine $engine,
        private AutomationService $automation,
    ) {}

    /**
     * @param  array{per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, AiConversation>
     */
    public function list(User $user, array $filters): LengthAwarePaginator
    {
        return $this->conversations->paginateFor($user, $filters['per_page'] ?? self::PER_PAGE);
    }

    /**
     * The conversation with its messages.
     */
    public function find(User $user, int $id): AiConversation
    {
        return $this->conversations->findWithMessagesFor($user, $id);
    }

    /**
     * Answers a question and records both sides of the exchange. Without a
     * conversation id a new conversation is started. Workflows waiting for a
     * handover start when the question goes to a person. Returns the answer.
     */
    public function ask(User $user, string $question, ?int $conversationId = null): AiMessage
    {
        $conversation = $conversationId ? $this->conversations->findFor($user, $conversationId) : null;
        $wasEscalated = $conversation?->status === ConversationStatus::Escalated;
        $askedAt = now();
        $answer = $this->engine->answer($question, $conversation ? $this->history($conversation) : []);

        $message = DB::transaction(function () use ($user, $question, $conversation, $askedAt, $answer): AiMessage {
            $conversation = $this->recordOutcome($user, $question, $conversation, $answer);

            $this->messages->create($conversation, [
                'role' => MessageRole::User,
                'content' => $question,
                'created_at' => $askedAt,
            ]);

            return $this->messages->create($conversation, [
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
            ]);
        });

        if (! $answer->grounded && ! $wasEscalated) {
            $this->automation->raise(TriggerType::ConversationEscalated, [
                'conversation_id' => $message->conversation_id,
                'question' => $question,
                'asked_by' => $user->name,
            ]);
        }

        return $message;
    }

    /**
     * Starts the conversation, or updates the one that was continued.
     */
    private function recordOutcome(User $user, string $question, ?AiConversation $conversation, Answer $answer): AiConversation
    {
        $status = $answer->grounded ? ConversationStatus::Resolved : ConversationStatus::Escalated;

        if ($conversation === null) {
            return $this->conversations->create([
                'user_id' => $user->getKey(),
                'title' => Str::limit($question, 150),
                'status' => $status,
            ]);
        }

        // Once handed over, a conversation stays with a person.
        $this->conversations->recordActivity(
            $conversation,
            $status === ConversationStatus::Escalated ? $status : $conversation->status,
        );

        return $conversation;
    }

    /**
     * @return list<array{role: 'user'|'assistant', content: string}>
     */
    private function history(AiConversation $conversation): array
    {
        return $this->messages->latestIn($conversation, (int) config('nexusflow.ai.history_messages'))
            ->map(fn (AiMessage $message): array => ['role' => $message->role->value, 'content' => $message->content])
            ->all();
    }
}
