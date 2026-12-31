<?php

namespace App\Repositories\Eloquent;

use App\Enums\ConversationStatus;
use App\Models\AiConversation;
use App\Models\User;
use App\Repositories\Contracts\AiConversationRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AiConversationRepository implements AiConversationRepositoryInterface
{
    public function paginateFor(User $user, int $perPage): LengthAwarePaginator
    {
        return $this->ownedBy($user)
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findFor(User $user, int $id): AiConversation
    {
        return $this->ownedBy($user)->findOrFail($id);
    }

    public function findWithMessagesFor(User $user, int $id): AiConversation
    {
        return $this->ownedBy($user)
            ->with(['messages' => fn ($query) => $query->orderBy('created_at')->orderBy('id')])
            ->findOrFail($id);
    }

    public function create(array $attributes): AiConversation
    {
        return AiConversation::query()->create($attributes);
    }

    public function recordActivity(AiConversation $conversation, ConversationStatus $status): void
    {
        $conversation->status = $status;
        $conversation->touch();
    }

    public function totalsBetween(CarbonInterface $from, CarbonInterface $until): object
    {
        return AiConversation::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $until)
            ->toBase()
            ->selectRaw('count(*) as total, sum(case when status = ? then 1 else 0 end) as resolved', [ConversationStatus::Resolved->value])
            ->first();
    }

    public function dailyTotalsSince(CarbonInterface $since): Collection
    {
        return AiConversation::query()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as resolved', [ConversationStatus::Resolved->value])
            ->groupByRaw('date(created_at)')
            ->get()
            ->keyBy('day');
    }

    /**
     * @return Builder<AiConversation>
     */
    private function ownedBy(User $user): Builder
    {
        return AiConversation::query()->where('user_id', $user->getKey());
    }
}
