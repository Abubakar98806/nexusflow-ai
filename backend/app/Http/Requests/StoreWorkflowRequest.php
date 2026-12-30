<?php

namespace App\Http\Requests;

/**
 * A new workflow needs a name, a trigger and a full graph.
 */
class StoreWorkflowRequest extends WorkflowRequest
{
    protected function presence(): string
    {
        return 'required';
    }
}
