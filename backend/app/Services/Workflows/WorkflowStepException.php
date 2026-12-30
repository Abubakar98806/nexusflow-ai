<?php

namespace App\Services\Workflows;

use RuntimeException;

/**
 * A step could not do its work. The message is shown in the execution trace.
 */
class WorkflowStepException extends RuntimeException {}
