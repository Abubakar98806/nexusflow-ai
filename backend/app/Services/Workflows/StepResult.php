<?php

namespace App\Services\Workflows;

readonly class StepResult
{
    /**
     * @param  array<string, mixed>  $output  Available to later nodes as {{nodes.<id>.<key>}}.
     * @param  string|null  $branch  Follow only the edges leaving this handle; null follows all.
     */
    public function __construct(
        public array $output,
        public ?string $branch = null,
    ) {}
}
