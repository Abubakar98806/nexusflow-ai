<?php

namespace App\Services\Leads;

use App\Enums\TriggerType;
use App\Models\Lead;
use App\Models\User;
use App\Repositories\Contracts\LeadRepositoryInterface;
use App\Services\Audit\AuditService;
use App\Services\Workflows\AutomationService;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The leads of the current workspace.
 */
class LeadService
{
    private const PER_PAGE = 25;

    public function __construct(
        private LeadRepositoryInterface $leads,
        private LeadIntake $intake,
        private LeadScorer $scorer,
        private AuditService $audit,
        private AutomationService $automation,
    ) {}

    /**
     * @param  array<string, mixed>  $filters  See LeadRepositoryInterface::paginate(), plus per_page.
     * @return LengthAwarePaginator<int, Lead>
     */
    public function list(array $filters): LengthAwarePaginator
    {
        return $this->leads->paginate($filters, $filters['per_page'] ?? self::PER_PAGE);
    }

    /**
     * Scores the new lead and starts the workflows waiting for one.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $actor): Lead
    {
        $lead = $this->intake->add($attributes);

        $this->audit->record('lead.created', $actor, ['lead_id' => $lead->getKey()], workspaceId: $lead->workspace_id);
        $this->automation->raise(TriggerType::LeadCreated, ['lead_id' => $lead->getKey()]);

        return $this->leads->loadAssignedAgent($lead->refresh());
    }

    /**
     * Scores the lead again when the message or the deal value changes. Nothing
     * is saved or logged when every value stays the same.
     *
     * @param  array<string, mixed>  $changes
     */
    public function update(Lead $lead, array $changes, User $actor): Lead
    {
        $lead->fill($changes);

        if ($lead->isDirty(['message', 'deal_value_cents'])) {
            $this->scorer->apply($lead);
        }

        if ($lead->isDirty()) {
            $changed = array_keys($lead->getDirty());

            $this->leads->update($lead, ['last_activity_at' => now()]);
            $this->audit->record('lead.updated', $actor, [
                'lead_id' => $lead->getKey(),
                'changed' => $changed,
            ], workspaceId: $lead->workspace_id);
            $this->automation->raise(TriggerType::LeadUpdated, ['lead_id' => $lead->getKey(), 'changed' => $changed]);
        }

        return $this->leads->loadAssignedAgent($lead);
    }
}
