<?php

namespace App\Repositories\Contracts;

use App\Models\AiConversation;
use App\Models\AiMessage;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Limited to the current workspace unless a method says otherwise. "Answers"
 * are the messages written by the assistant.
 */
interface AiMessageRepositoryInterface
{
    /**
     * The latest messages of a conversation, oldest first, with role and content only.
     *
     * @return Collection<int, AiMessage>
     */
    public function latestIn(AiConversation $conversation, int $limit): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(AiConversation $conversation, array $attributes): AiMessage;

    /**
     * Answers given from the first moment up to, but not including, the second.
     *
     * @return object{total: int|string, latency: mixed, confidence: mixed, prompt_tokens: int|string|null, completion_tokens: int|string|null}
     */
    public function answerTotalsBetween(CarbonInterface $from, CarbonInterface $until): object;

    /**
     * Average latency and used tokens per day. Days without answers are missing.
     *
     * @return Collection<string, object{day: string, latency: mixed, tokens: int|string}>
     */
    public function dailyAnswerTotalsSince(CarbonInterface $since): Collection;

    /**
     * Tokens used per workspace id, across all workspaces. For super admins only.
     *
     * @return Collection<int, int|string>
     */
    public function tokensPerWorkspaceSince(CarbonInterface $since): Collection;
}
