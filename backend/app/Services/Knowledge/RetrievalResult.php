<?php

namespace App\Services\Knowledge;

/**
 * confidence says how much of the question the retrieved passages cover (0 to 1).
 */
readonly class RetrievalResult
{
    /**
     * @param  list<RetrievedChunk>  $chunks  Best match first.
     * @param  array<string, float>  $termWeights  Query term => importance.
     */
    public function __construct(
        public array $chunks,
        public array $termWeights,
        public float $confidence,
    ) {}
}
