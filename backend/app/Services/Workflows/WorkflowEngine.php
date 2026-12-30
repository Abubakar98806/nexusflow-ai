<?php

namespace App\Services\Workflows;

use App\Enums\RunStatus;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Repositories\Contracts\WorkflowRepositoryInterface;
use App\Repositories\Contracts\WorkflowRunRepositoryInterface;
use Throwable;

/**
 * Runs a workflow's node graph and records what every node did.
 *
 * A node runs when at least one edge leading to it was followed. After a node
 * fails, the rest of the graph is skipped and the run is marked as failed.
 */
class WorkflowEngine
{
    public function __construct(
        private NodeRegistry $registry,
        private WorkflowRepositoryInterface $workflows,
        private WorkflowRunRepositoryInterface $runs,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function run(Workflow $workflow, array $payload, ?User $user = null): WorkflowRun
    {
        $startedAt = hrtime(true);

        $run = $this->runs->create($workflow, [
            'triggered_by' => $user?->getKey(),
            'status' => RunStatus::Running,
            'trigger_payload_json' => $payload,
            'execution_trace_json' => [],
        ]);

        $trace = $this->walk(new WorkflowGraph($workflow->nodes_json, $workflow->edges_json), new RunContext($payload));
        $hasFailed = in_array('failed', array_column($trace, 'status'), true);

        $this->runs->update($run, [
            'status' => $hasFailed ? RunStatus::Failed : RunStatus::Completed,
            'execution_trace_json' => $trace,
            'duration_ms' => max(1, (int) round($this->elapsed($startedAt))),
        ]);

        $this->workflows->recordRun($workflow);

        return $run;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function walk(WorkflowGraph $graph, RunContext $context): array
    {
        $trace = [];
        $results = [];
        $hasFailed = false;

        foreach ($graph->ordered() as $position => $node) {
            $id = (string) $node['id'];
            $step = [
                'step' => $position + 1,
                'node_id' => $id,
                'node_type' => $node['type'],
                'label' => $node['data']['label'] ?? $node['type'],
            ];

            if ($hasFailed || ! $this->isReached($graph, $node, $results)) {
                $trace[] = [
                    ...$step,
                    'status' => 'skipped',
                    'reason' => $hasFailed ? 'An earlier step failed.' : 'No path led to this step.',
                ];

                continue;
            }

            $startedAt = hrtime(true);
            $step['started_at'] = now()->toIso8601ZuluString('millisecond');
            $config = $context->resolve($node['data']['config'] ?? []);
            $step['input'] = $config;

            try {
                $result = $this->registry->handler($node['type'])->execute($config, $context);
            } catch (Throwable $exception) {
                $hasFailed = true;

                if (! $exception instanceof WorkflowStepException) {
                    report($exception);
                }

                $trace[] = [
                    ...$step,
                    'status' => 'failed',
                    'error' => $exception instanceof WorkflowStepException
                        ? $exception->getMessage()
                        : 'This step stopped because of an unexpected error.',
                    'duration_ms' => $this->elapsed($startedAt),
                ];

                continue;
            }

            $results[$id] = $result;
            $context->remember($id, $result->output);

            $trace[] = [
                ...$step,
                'status' => 'completed',
                'output' => $result->output,
                'branch' => $result->branch,
                'duration_ms' => $this->elapsed($startedAt),
            ];
        }

        return $trace;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, StepResult>  $results
     */
    private function isReached(WorkflowGraph $graph, array $node, array $results): bool
    {
        if ($node['type'] === NodeRegistry::TRIGGER) {
            return true;
        }

        foreach ($graph->incoming($node['id']) as $edge) {
            $result = $results[$edge['source']] ?? null;

            if ($result !== null && ($result->branch === null || $result->branch === ($edge['sourceHandle'] ?? null))) {
                return true;
            }
        }

        return false;
    }

    private function elapsed(int $startedAt): float
    {
        return round((hrtime(true) - $startedAt) / 1_000_000, 1);
    }
}
