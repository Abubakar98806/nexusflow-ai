<?php

namespace App\Services\Ai;

/**
 * @phpstan-type Citation array{document_id: int, document_title: string, chunk_index: int, snippet: string, relevance_score: float}
 */
readonly class Answer
{
    /**
     * @param  list<Citation>  $citations  A [n] marker in the text refers to the n-th citation.
     * @param  bool  $grounded  False when the knowledge base does not answer the question.
     */
    public function __construct(
        public string $text,
        public array $citations,
        public float $confidence,
        public bool $grounded,
        public int $latencyMs,
        public string $provider,
        public string $model,
        public int $promptTokens,
        public int $completionTokens,
    ) {}
}
