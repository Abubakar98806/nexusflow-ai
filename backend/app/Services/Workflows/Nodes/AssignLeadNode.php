<?php

namespace App\Services\Workflows\Nodes;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;

/**
 * Assigns the run's lead to a named agent, or to the agent with the fewest open leads.
 */
class AssignLeadNode implements NodeHandler
{
    public function rules(): array
    {
        return ['agent_email' => ['nullable', 'email']];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $lead = $context->lead();
        $email = $config['agent_email'] ?? null;

        // Users carry no workspace scope, so filter explicitly.
        $agents = User::query()
            ->where('workspace_id', $lead->workspace_id)
            ->when(
                filled($email),
                fn ($query) => $query->where('email', $email)->whereIn('role', [UserRole::Agent, UserRole::Admin]),
                fn ($query) => $query->where('role', UserRole::Agent),
            )
            ->orderBy('id')
            ->get();

        if ($agents->isEmpty()) {
            throw new WorkflowStepException(filled($email)
                ? 'The chosen agent is not a member of this workspace.'
                : 'This workspace has no agents to assign.');
        }

        $openLeads = Lead::query()
            ->whereIn('assigned_agent_id', $agents->modelKeys())
            ->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost])
            ->whereKeyNot($lead->getKey())
            ->selectRaw('assigned_agent_id, count(*) as open_leads')
            ->groupBy('assigned_agent_id')
            ->pluck('open_leads', 'assigned_agent_id');

        $agent = $agents->sortBy(fn (User $user): int => (int) ($openLeads[$user->getKey()] ?? 0))->first();

        $lead->update(['assigned_agent_id' => $agent->getKey(), 'last_activity_at' => now()]);

        return new StepResult([
            'lead_id' => $lead->getKey(),
            'agent_id' => $agent->getKey(),
            'agent_name' => $agent->name,
            'agent_open_leads' => (int) ($openLeads[$agent->getKey()] ?? 0) + 1,
        ]);
    }
}
