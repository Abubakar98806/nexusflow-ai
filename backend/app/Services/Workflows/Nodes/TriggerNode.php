<?php

namespace App\Services\Workflows\Nodes;

use App\Repositories\Contracts\LeadRepositoryInterface;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;

/**
 * Starts a run with the trigger payload, and loads the lead it refers to.
 */
class TriggerNode implements NodeHandler
{
    public function __construct(private LeadRepositoryInterface $leads) {}

    public function rules(): array
    {
        return [
            'required_fields' => ['sometimes', 'array', 'max:20'],
            'required_fields.*' => ['string', 'max:60'],
        ];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $missing = array_filter(
            $config['required_fields'] ?? [],
            fn (string $field): bool => blank($context->payload[$field] ?? null),
        );

        if ($missing !== []) {
            throw new WorkflowStepException('The trigger payload is missing: '.implode(', ', $missing).'.');
        }

        $output = ['received_fields' => array_keys($context->payload)];
        $leadId = $context->payload['lead_id'] ?? null;

        if ($leadId !== null) {
            $lead = is_numeric($leadId) ? $this->leads->find((int) $leadId) : null;

            if ($lead === null) {
                throw new WorkflowStepException('The lead in the trigger payload does not exist in this workspace.');
            }

            $context->useLead($lead);
            $output['lead'] = RunContext::leadData($lead);
        }

        return new StepResult($output);
    }
}
