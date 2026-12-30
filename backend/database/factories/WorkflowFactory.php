<?php

namespace Database\Factories;

use App\Enums\TriggerType;
use App\Models\Workflow;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workflow>
 */
class WorkflowFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->sentence(3),
            'trigger_type' => TriggerType::Manual,
            'is_active' => true,
            'nodes_json' => [
                ['id' => 'start', 'type' => 'trigger', 'position' => ['x' => 0, 'y' => 0], 'data' => ['label' => 'Start', 'config' => []]],
            ],
            'edges_json' => [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  list<array<string, mixed>>  $edges
     */
    public function graph(array $nodes, array $edges): static
    {
        return $this->state(['nodes_json' => $nodes, 'edges_json' => $edges]);
    }
}
