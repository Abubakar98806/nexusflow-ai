<?php

namespace App\Services\Workflows\Nodes;

use App\Services\Leads\LeadIntake;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Turns the data of a run into a scored lead, e.g. from a website form. Later
 * steps work with this lead.
 */
class CreateLeadNode implements NodeHandler
{
    public function __construct(private LeadIntake $intake) {}

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'deal_value' => ['nullable'],
            'source' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'],
        ];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $email = Str::lower((string) $this->text($config, 'email', 255));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            throw new WorkflowStepException('The lead needs a valid email address.');
        }

        $dealValue = $config['deal_value'] ?? null;

        ['lead' => $lead, 'is_new' => $isNew] = $this->intake->addOrUpdate([
            'email' => $email,
            'name' => $this->text($config, 'name', 120),
            'company' => $this->text($config, 'company', 160),
            'job_title' => $this->text($config, 'job_title', 120),
            'message' => $this->text($config, 'message', 5000),
            'source' => $config['source'] ?? 'website',
            'deal_value_cents' => is_numeric($dealValue) ? (int) round(min(max((float) $dealValue, 0), 1_000_000_000) * 100) : null,
        ]);

        $context->useLead($lead);

        return new StepResult([
            'is_new' => $isNew,
            'lead_id' => $lead->getKey(),
            'lead' => RunContext::leadData($lead),
            'score' => $lead->score,
        ]);
    }

    /**
     * Null when the setting is empty or did not become text.
     *
     * @param  array<string, mixed>  $config
     */
    private function text(array $config, string $field, int $maxLength): ?string
    {
        $value = $config[$field] ?? null;
        $text = is_scalar($value) ? Str::substr(trim((string) $value), 0, $maxLength) : '';

        return $text === '' ? null : $text;
    }
}
