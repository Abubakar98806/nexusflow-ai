<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiModel implements LanguageModel
{
    public function provider(): string
    {
        return 'gemini';
    }

    public function model(): string
    {
        return config('nexusflow.ai.gemini.model');
    }

    public function generate(string $instructions, array $messages): ModelReply
    {
        $response = Http::baseUrl(config('nexusflow.ai.gemini.base_url'))
            ->withHeaders(['x-goog-api-key' => config('nexusflow.ai.gemini.key')])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(config('nexusflow.ai.timeout'))
            ->post("/models/{$this->model()}:generateContent", [
                'system_instruction' => ['parts' => [['text' => $instructions]]],
                'contents' => array_map(fn (array $message): array => [
                    'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                    'parts' => [['text' => $message['content']]],
                ], $messages),
                'generationConfig' => ['maxOutputTokens' => config('nexusflow.ai.max_output_tokens')],
            ])
            ->throw();

        $text = collect($response->json('candidates.0.content.parts', []))
            ->reject(fn (array $part): bool => $part['thought'] ?? false)
            ->pluck('text')
            ->implode('');

        if (trim($text) === '') {
            throw new RuntimeException('Gemini returned an empty answer.');
        }

        return new ModelReply(
            trim($text),
            (int) $response->json('usageMetadata.promptTokenCount'),
            (int) $response->json('usageMetadata.candidatesTokenCount') + (int) $response->json('usageMetadata.thoughtsTokenCount'),
        );
    }
}
