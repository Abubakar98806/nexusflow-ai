<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiModel implements LanguageModel
{
    public function provider(): string
    {
        return 'openai';
    }

    public function model(): string
    {
        return config('nexusflow.ai.openai.model');
    }

    public function generate(string $instructions, array $messages): ModelReply
    {
        $response = Http::baseUrl(config('nexusflow.ai.openai.base_url'))
            ->withToken(config('nexusflow.ai.openai.key'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(config('nexusflow.ai.timeout'))
            ->post('/chat/completions', [
                'model' => $this->model(),
                'messages' => [['role' => 'system', 'content' => $instructions], ...$messages],
                'max_completion_tokens' => config('nexusflow.ai.max_output_tokens'),
            ])
            ->throw();

        $text = $response->json('choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('OpenAI returned an empty answer.');
        }

        return new ModelReply(
            trim($text),
            (int) $response->json('usage.prompt_tokens'),
            (int) $response->json('usage.completion_tokens'),
        );
    }
}
