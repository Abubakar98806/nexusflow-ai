<?php

namespace App\Repositories\Contracts;

use App\Enums\ConversationStatus;
use App\Models\AiConversation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Limited to the current workspace. People reach only their own conversations.
 */
interface AiConversationRepositoryInterface
{
    /**
     * Latest activity first, without the messages.
     *
     * @return LengthAwarePaginator<int, AiConversation>
     */
    public function paginateFor(User $user, int $perPage): LengthAwarePaginator;

    /**
     * Fails when the conversation does not exist or belongs to someone else.
     */
    public function findFor(User $user, int $id): AiConversation;

    /**
     * As findFor(), with the messages in the order they were written.
     */
    public function findWithMessagesFor(User $user, int $id): AiConversation;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): AiConversation;

    /**
     * Sets the status and moves the conversation to the top of the list, even
     * when the status stays the same.
     */
    public function recordActivity(AiConversation $conversation, ConversationStatus $status): void;

    /**
     * Conversations started from the first moment up to, but not including, the second.
     *
     * @return object{total: int|string, resolved: int|string|null}
     */
    public function totalsBetween(CarbonInterface $from, CarbonInterface $until): object;

    /**
     * As totalsBetween(), per day until now. Days without conversations are missing.
     *
     * @return Collection<string, object{day: string, total: int|string, resolved: int|string}>
     */
    public function dailyTotalsSince(CarbonInterface $since): Collection;
}
