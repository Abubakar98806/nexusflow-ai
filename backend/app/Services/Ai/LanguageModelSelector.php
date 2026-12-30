<?php

namespace App\Services\Ai;

/**
 * Picks the hosted model configured in .env, or null for the built-in engine.
 */
class LanguageModelSelector
{
    public function __construct(
        private OpenAiModel $openAi,
        private GeminiModel $gemini,
    ) {}

    public function select(): ?LanguageModel
    {
        $openAi = filled(config('nexusflow.ai.openai.key')) ? $this->openAi : null;
        $gemini = filled(config('nexusflow.ai.gemini.key')) ? $this->gemini : null;

        return match (config('nexusflow.ai.provider')) {
            'local' => null,
            'openai' => $openAi,
            'gemini' => $gemini,
            default => $openAi ?? $gemini,
        };
    }
}
