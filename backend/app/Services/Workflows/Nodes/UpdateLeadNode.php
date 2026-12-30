<?php

namespace App\Services\Workflows\Nodes;

use App\Enums\LeadStatus;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Changes the status of the run's lead and/or adds a note to it.
 */
class UpdateLeadNode implements NodeHandler
{
    private const MAX_NOTES_LENGTH = 10_000;

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'required_without:note', Rule::enum(LeadStatus::class)],
            'note' => ['nullable', 'required_without:status', 'string', 'max:2000'],
        ];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $lead = $context->lead();
        $previousStatus = $lead->status;

        if (filled($config['status'] ?? null)) {
            $lead->status = LeadStatus::from($config['status']);
        }

        if (filled($config['note'] ?? null)) {
            $note = is_scalar($config['note']) ? (string) $config['note'] : json_encode($config['note'], JSON_UNESCAPED_UNICODE);
            // Keep the newest notes when the field is full.
            $lead->notes = Str::substr(trim($lead->notes."\n".$note), -self::MAX_NOTES_LENGTH);
        }

        $lead->last_activity_at = now();
        $lead->save();

        return new StepResult([
            'lead_id' => $lead->getKey(),
            'previous_status' => $previousStatus->value,
            'status' => $lead->status->value,
            'note_added' => filled($config['note'] ?? null),
        ]);
    }
}
