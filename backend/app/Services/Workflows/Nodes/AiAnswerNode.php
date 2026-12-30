<?php

namespace App\Services\Workflows\Nodes;

use App\Services\Ai\AnswerEngine;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;
use Illuminate\Support\Str;

/**
 * Answers a question from the workspace's knowledge base.
 */
class AiAnswerNode implements NodeHandler
{
    public function __construct(private AnswerEngine $engine) {}

    public function rules(): array
    {
        return ['question' => ['required', 'string', 'max:2000']];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $question = is_scalar($config['question']) ? trim((string) $config['question']) : '';

        if ($question === '') {
            throw new WorkflowStepException('The question is empty.');
        }

        $answer = $this->engine->answer(Str::limit($question, 2000, ''));

        return new StepResult([
            'answer' => $answer->text,
            'grounded' => $answer->grounded,
            'confidence_score' => $answer->confidence,
            'citations' => $answer->citations,
            'provider' => $answer->provider,
            'tokens' => $answer->promptTokens + $answer->completionTokens,
        ]);
    }
}
