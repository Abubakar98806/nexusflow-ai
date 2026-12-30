<?php

namespace App\Services\Workflows;

use Illuminate\Support\Facades\Validator;

/**
 * Checks that a graph can run. Expects nodes and edges whose basic shape was
 * already validated by the form request.
 */
class WorkflowGraphValidator
{
    public function __construct(private NodeRegistry $registry) {}

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  list<array<string, mixed>>  $edges
     * @return array<string, list<string>> Request field => messages.
     */
    public function errors(array $nodes, array $edges): array
    {
        $errors = [];
        $types = array_column($nodes, 'type', 'id');
        $typeCounts = array_count_values(array_column($nodes, 'type'));
        $maxHttpNodes = (int) config('nexusflow.workflows.max_http_nodes');

        if (($typeCounts[NodeRegistry::TRIGGER] ?? 0) !== 1) {
            $errors['nodes'][] = 'A workflow needs exactly one trigger node.';
        }

        if (($typeCounts[NodeRegistry::HTTP_REQUEST] ?? 0) > $maxHttpNodes) {
            $errors['nodes'][] = "A workflow can have at most {$maxHttpNodes} HTTP request nodes.";
        }

        foreach ($nodes as $index => $node) {
            $rules = $this->registry->handler($node['type'])->rules();
            $config = Validator::make($node['data']['config'] ?? [], $rules);

            foreach ($config->errors()->messages() as $field => $messages) {
                $errors["nodes.{$index}.data.config.{$field}"] = $messages;
            }
        }

        $edgesAreConnected = true;

        foreach ($edges as $index => $edge) {
            if (! isset($types[$edge['source']], $types[$edge['target']])) {
                $errors["edges.{$index}"][] = 'This edge is connected to a node that does not exist.';
                $edgesAreConnected = false;

                continue;
            }

            if ($types[$edge['target']] === NodeRegistry::TRIGGER) {
                $errors["edges.{$index}"][] = 'A trigger node cannot have incoming edges.';
            }

            $branches = $this->registry->handler($types[$edge['source']])->branches();

            if ($branches !== null && ! in_array($edge['sourceHandle'] ?? null, $branches, true)) {
                $errors["edges.{$index}.sourceHandle"][] = 'Choose the handle this edge leaves from: '.implode(' or ', $branches).'.';
            }
        }

        if ($edgesAreConnected && (new WorkflowGraph($nodes, $edges))->hasCycle()) {
            $errors['edges'][] = 'A workflow cannot contain a loop.';
        }

        return $errors;
    }
}
