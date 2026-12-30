<?php

namespace App\Http\Requests;

/**
 * Only the fields that change have to be sent.
 */
class UpdateWorkflowRequest extends WorkflowRequest
{
    protected function presence(): string
    {
        return 'sometimes';
    }
}
