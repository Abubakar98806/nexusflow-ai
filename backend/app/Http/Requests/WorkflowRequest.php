<?php

namespace App\Http\Requests;

use App\Enums\TriggerType;
use App\Services\Workflows\NodeRegistry;
use App\Services\Workflows\WorkflowGraphValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * What creating and updating a workflow have in common. Nodes and edges always
 * travel together.
 */
abstract class WorkflowRequest extends FormRequest
{
    /**
     * The rule deciding whether the main fields must be sent.
     *
     * @return 'required'|'sometimes'
     */
    abstract protected function presence(): string;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $presence = $this->presence();

        return [
            'name' => [$presence, 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'trigger_type' => [$presence, Rule::enum(TriggerType::class)],
            'is_active' => ['sometimes', 'boolean'],

            'nodes' => [$presence, 'required_with:edges', 'list', 'min:1', 'max:'.config('nexusflow.workflows.max_nodes')],
            'nodes.*' => ['array'],
            'nodes.*.id' => ['required', 'string', 'max:60', 'regex:/^[\w\-]+$/', 'distinct:strict'],
            'nodes.*.type' => ['required', 'string', Rule::in(app(NodeRegistry::class)->types())],
            'nodes.*.position' => ['required', 'array'],
            'nodes.*.position.x' => ['required', 'numeric'],
            'nodes.*.position.y' => ['required', 'numeric'],
            'nodes.*.data' => ['sometimes', 'array'],
            'nodes.*.data.label' => ['sometimes', 'string', 'max:120'],
            'nodes.*.data.config' => ['sometimes', 'array'],

            'edges' => ['present_with:nodes', 'list', 'max:'.config('nexusflow.workflows.max_edges')],
            'edges.*' => ['array'],
            'edges.*.id' => ['required', 'string', 'max:120', 'distinct:strict'],
            'edges.*.source' => ['required', 'string', 'max:60'],
            'edges.*.target' => ['required', 'string', 'max:60'],
            'edges.*.sourceHandle' => ['nullable', 'string', 'max:60'],
            'edges.*.label' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(WorkflowGraphValidator $graph): array
    {
        return [
            function (Validator $validator) use ($graph): void {
                if ($validator->errors()->isNotEmpty() || ! $this->has('nodes')) {
                    return;
                }

                foreach ($graph->errors($this->input('nodes'), $this->input('edges')) as $field => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($field, $message);
                    }
                }
            },
        ];
    }

    /**
     * Column values for the workflow. Nodes and edges are stored as sent, so
     * React Flow properties such as style or width survive a round trip.
     *
     * @return array<string, mixed>
     */
    public function attributesToSave(): array
    {
        $attributes = $this->safe()->only(['name', 'description', 'trigger_type', 'is_active']);

        if ($this->has('nodes')) {
            $attributes['nodes_json'] = $this->input('nodes');
            $attributes['edges_json'] = $this->input('edges');
        }

        return $attributes;
    }
}
