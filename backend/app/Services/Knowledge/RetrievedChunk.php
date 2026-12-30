<?php

namespace App\Services\Knowledge;

/**
 * A passage matched by the retriever. relevance is between 0 and 1.
 */
readonly class RetrievedChunk
{
    public function __construct(
        public int $documentId,
        public string $documentTitle,
        public int $chunkIndex,
        public string $content,
        public float $relevance,
    ) {}
}
