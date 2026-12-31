<?php

namespace App\Repositories\Eloquent;

use App\Enums\MessageRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Scopes\WorkspaceScope;
use App\Repositories\Contracts\AiMessageRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AiMessageRepository implements AiMessageRepositoryInterface
{
    public function latestIn(AiConversation $conversation, int $limit): Collection
    {
        return $conversation->messages()
            ->latest('created_at')
            ->limit($limit)
            ->get(['id', 'role', 'content', 'created_at'])
            ->reverse()
            ->values();
    }

    public function create(AiConversation $conversation, array $attributes): AiMessage
    {
        return $conversation->messages()
            ->create(['workspace_id' => $conversation->workspace_id, ...$attributes])
            ->setRelation('conversation', $conversation);
    }

    public function answerTotalsBetween(CarbonInterface $from, CarbonInterface $until): object
    {
        return $this->answersSince($from)
            ->where('created_at', '<', $until)
            ->toBase()
            ->selectRaw('count(*) as total, avg(latency_ms) as latency, avg(confidence_score) as confidence')
            ->selectRaw('sum(prompt_tokens) as prompt_tokens, sum(completion_tokens) as completion_tokens')
            ->first();
    }

    public function dailyAnswerTotalsSince(CarbonInterface $since): Collection
    {
        return $this->answersSince($since)
            ->toBase()
            ->selectRaw('date(created_at) as day, avg(latency_ms) as latency, sum(prompt_tokens + completion_tokens) as tokens')
            ->groupByRaw('date(created_at)')
            ->get()
            ->keyBy('day');
    }

    public function tokensPerWorkspaceSince(CarbonInterface $since): Collection
    {
        return $this->answersSince($since)
            ->withoutGlobalScope(WorkspaceScope::class)
            ->toBase()
            ->selectRaw('workspace_id, sum(prompt_tokens + completion_tokens) as tokens')
            ->groupBy('workspace_id')
            ->pluck('tokens', 'workspace_id');
    }

    /**
     * @return Builder<AiMessage>
     */
    private function answersSince(CarbonInterface $since): Builder
    {
        return AiMessage::query()
            ->where('role', MessageRole::Assistant)
            ->where('created_at', '>=', $since);
    }
}
