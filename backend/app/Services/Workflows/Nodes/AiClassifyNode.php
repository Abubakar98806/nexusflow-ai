<?php

namespace App\Services\Workflows\Nodes;

use App\Services\Leads\LeadScorer;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;

/**
 * Reads sentiment and intent from a text.
 */
class AiClassifyNode implements NodeHandler
{
    public function __construct(private LeadScorer $scorer) {}

    public function rules(): array
    {
        return ['text' => ['required', 'string', 'max:5000']];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        if (! is_scalar($config['text']) || blank($config['text'])) {
            throw new WorkflowStepException('There is no text to classify.');
        }

        ['sentiment' => $sentiment, 'intent' => $intent] = $this->scorer->classify((string) $config['text']);

        return new StepResult(['sentiment' => $sentiment->value, 'intent' => $intent->value]);
    }
}
