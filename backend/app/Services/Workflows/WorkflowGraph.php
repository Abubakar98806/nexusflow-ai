<?php

namespace App\Services\Workflows;

/**
 * Read-only view of a React Flow graph, ordered so that every node comes after
 * the nodes leading to it.
 */
class WorkflowGraph
{
    /** @var array<string, array<string, mixed>> */
    private array $nodes = [];

    /** @var array<string, list<array<string, mixed>>> Incoming edges per node id. */
    private array $incoming = [];

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  list<array<string, mixed>>  $edges
     */
    public function __construct(array $nodes, private array $edges)
    {
        foreach ($nodes as $node) {
            $this->nodes[$node['id']] = $node;
        }

        foreach ($edges as $edge) {
            $this->incoming[$edge['target']][] = $edge;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function incoming(string $nodeId): array
    {
        return $this->incoming[$nodeId] ?? [];
    }

    /**
     * Nodes in execution order. Nodes on a cycle are missing from the result.
     *
     * @return list<array<string, mixed>>
     */
    public function ordered(): array
    {
        $waitingFor = array_map(fn (array $node): int => count($this->incoming($node['id'])), $this->nodes);
        $ready = array_keys(array_filter($waitingFor, fn (int $count): bool => $count === 0));
        $ordered = [];

        while ($ready !== []) {
            $id = array_shift($ready);
            $ordered[] = $this->nodes[$id];

            foreach ($this->edges as $edge) {
                // PHP turns numeric ids into integer keys, so compare as text.
                if ((string) $edge['source'] === (string) $id && --$waitingFor[$edge['target']] === 0) {
                    $ready[] = $edge['target'];
                }
            }
        }

        return $ordered;
    }

    public function hasCycle(): bool
    {
        return count($this->ordered()) < count($this->nodes);
    }
}
