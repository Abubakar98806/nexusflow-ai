<?php

namespace App\Services\Workflows\Nodes;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\LeadRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;
use Illuminate\Database\Eloquent\Collection;

/**
 * Assigns the run's lead to a named agent, or to the agent with the fewest open leads.
 */
class AssignLeadNode implements NodeHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private LeadRepositoryInterface $leads,
    ) {}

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

        $agents = $this->candidates($lead->workspace_id, $email);

        if ($agents->isEmpty()) {
            throw new WorkflowStepException(filled($email)
                ? 'The chosen agent is not a member of this workspace.'
                : 'This workspace has no agents to assign.');
        }

        $openLeads = $this->leads->openLeadsPerAgent($agents->modelKeys(), $lead);
        $agent = $agents->sortBy(fn (User $user): int => (int) ($openLeads[$user->getKey()] ?? 0))->first();

        $this->leads->update($lead, ['assigned_agent_id' => $agent->getKey(), 'last_activity_at' => now()]);

        return new StepResult([
            'lead_id' => $lead->getKey(),
            'agent_id' => $agent->getKey(),
            'agent_name' => $agent->name,
            'agent_open_leads' => (int) ($openLeads[$agent->getKey()] ?? 0) + 1,
        ]);
    }

    /**
     * The named agent or admin, or else every agent.
     *
     * @return Collection<int, User>
     */
    private function candidates(int $workspaceId, ?string $email): Collection
    {
        if (blank($email)) {
            return $this->users->membersWithRole($workspaceId, UserRole::Agent);
        }

        $member = $this->users->findInWorkspaceByEmail($workspaceId, $email);

        return new Collection($member?->hasRole(UserRole::Agent, UserRole::Admin) ? [$member] : []);
    }
}
