<?php

namespace App\Services\Workflows;

use App\Models\Lead;

/**
 * Data shared by the nodes of one run. Node settings read it with placeholders:
 * {{trigger.<key>}}, {{lead.<field>}} and {{nodes.<id>.<key>}}.
 */
class RunContext
{
    /** @var array<string, array<string, mixed>> */
    private array $outputs = [];

    private ?Lead $lead = null;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public readonly array $payload) {}

    /**
     * @param  array<string, mixed>  $output
     */
    public function remember(string $nodeId, array $output): void
    {
        $this->outputs[$nodeId] = $output;
    }

    public function useLead(Lead $lead): void
    {
        $this->lead = $lead;
    }

    /**
     * The lead this run is about, from the trigger payload's lead_id.
     */
    public function lead(): Lead
    {
        return $this->lead ?? throw new WorkflowStepException('This step needs a lead. Send lead_id in the trigger payload.');
    }

    /**
     * Fills in the placeholders of a setting. A setting made of one placeholder
     * keeps the value's type; anything else becomes text.
     */
    public function resolve(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map($this->resolve(...), $value);
        }

        if (! is_string($value)) {
            return $value;
        }

        if (preg_match('/^\{\{\s*([\w.\-]+)\s*\}\}$/', $value, $match)) {
            return $this->lookup($match[1]);
        }

        return preg_replace_callback(
            '/\{\{\s*([\w.\-]+)\s*\}\}/',
            function (array $match): string {
                $found = $this->lookup($match[1]);

                return is_scalar($found) || $found === null
                    ? (is_bool($found) ? ($found ? 'true' : 'false') : (string) $found)
                    : (string) json_encode($found, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            },
            $value,
        );
    }

    private function lookup(string $path): mixed
    {
        return data_get([
            'trigger' => $this->payload,
            'nodes' => $this->outputs,
            'lead' => $this->lead ? self::leadData($this->lead) : [],
        ], $path);
    }

    /**
     * @return array<string, mixed>
     */
    public static function leadData(Lead $lead): array
    {
        return [
            'id' => $lead->getKey(),
            'name' => $lead->name,
            'email' => $lead->email,
            'company' => $lead->company,
            'status' => $lead->status->value,
            'score' => $lead->score,
            'sentiment' => $lead->sentiment->value,
            'intent' => $lead->intent->value,
            'deal_value' => $lead->deal_value_cents / 100,
            'message' => $lead->message,
        ];
    }
}
