<?php

namespace App\Services\Workflows\Nodes;

use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;

/**
 * One kind of workflow node. Settings come from the node's data.config.
 */
interface NodeHandler
{
    /**
     * Validation rules for data.config when a workflow is saved.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Handles an edge may leave from; null when the node has a single exit.
     *
     * @return list<string>|null
     */
    public function branches(): ?array;

    /**
     * @param  array<string, mixed>  $config  Settings with placeholders filled in.
     *
     * @throws WorkflowStepException
     */
    public function execute(array $config, RunContext $context): StepResult;
}
