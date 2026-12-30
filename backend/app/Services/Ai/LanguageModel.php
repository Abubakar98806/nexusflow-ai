<?php

namespace App\Services\Ai;

/**
 * A hosted chat model. Implementations throw on any failed or empty response,
 * and the answer engine then falls back to the built-in extractive engine.
 */
interface LanguageModel
{
    public function provider(): string;

    public function model(): string;

    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     */
    public function generate(string $instructions, array $messages): ModelReply;
}
