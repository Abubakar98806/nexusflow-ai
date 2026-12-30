<?php

namespace App\Services\Ai;

readonly class ModelReply
{
    public function __construct(
        public string $text,
        public int $promptTokens,
        public int $completionTokens,
    ) {}
}
