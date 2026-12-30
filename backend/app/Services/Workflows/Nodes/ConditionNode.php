<?php

namespace App\Services\Workflows\Nodes;

use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Compares two values and continues on the "true" or the "false" handle.
 */
class ConditionNode implements NodeHandler
{
    private const NUMERIC_OPERATORS = ['greater_than', 'greater_or_equal', 'less_than', 'less_or_equal'];

    private const OPERATORS = [
        'equals', 'not_equals', 'contains', 'is_empty', 'is_not_empty', ...self::NUMERIC_OPERATORS,
    ];

    public function rules(): array
    {
        return [
            'field' => ['required', 'string', 'max:200'],
            'operator' => ['required', Rule::in(self::OPERATORS)],
            'value' => ['nullable'],
        ];
    }

    public function branches(): ?array
    {
        return ['true', 'false'];
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $actual = $config['field'];
        $expected = $config['value'] ?? null;
        $operator = $config['operator'];

        if (in_array($operator, self::NUMERIC_OPERATORS, true) && (! is_numeric($actual) || ! is_numeric($expected))) {
            throw new WorkflowStepException("The operator {$operator} needs two numbers.");
        }

        $matched = match ($operator) {
            'equals' => $this->normalize($actual) === $this->normalize($expected),
            'not_equals' => $this->normalize($actual) !== $this->normalize($expected),
            'contains' => str_contains($this->normalize($actual), $this->normalize($expected)),
            'is_empty' => blank($actual),
            'is_not_empty' => filled($actual),
            'greater_than' => $actual > $expected,
            'greater_or_equal' => $actual >= $expected,
            'less_than' => $actual < $expected,
            'less_or_equal' => $actual <= $expected,
        };

        return new StepResult(['matched' => $matched, 'value' => $actual], $matched ? 'true' : 'false');
    }

    private function normalize(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => Str::lower((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            default => Str::lower(trim((string) $value)),
        };
    }
}
