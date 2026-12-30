<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListLeadsRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Services\Leads\LeadScorer;
use App\Support\TextSearch;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeadController extends Controller
{
    /**
     * Highest score first unless another sort is chosen.
     */
    public function index(ListLeadsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $leads = Lead::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => TextSearch::apply($query, ['name', 'email', 'company'], $search))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['sentiment'] ?? null, fn ($query, string $sentiment) => $query->where('sentiment', $sentiment))
            ->when($filters['intent'] ?? null, fn ($query, string $intent) => $query->where('intent', $intent))
            ->when($filters['assigned_agent_id'] ?? null, fn ($query, int|string $id) => $query->where('assigned_agent_id', $id))
            ->when($filters['min_score'] ?? null, fn ($query, int|string $score) => $query->where('score', '>=', $score))
            ->with('assignedAgent:id,name,email')
            ->orderBy($filters['sort'] ?? 'score', $filters['direction'] ?? 'desc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return LeadResource::collection($leads);
    }

    public function update(UpdateLeadRequest $request, Lead $lead, LeadScorer $scorer): LeadResource
    {
        $changes = $request->safe()->except('deal_value');

        if ($request->has('deal_value')) {
            $changes['deal_value_cents'] = (int) round($request->float('deal_value') * 100);
        }

        $lead->fill($changes);

        if ($lead->isDirty(['message', 'deal_value_cents'])) {
            $scorer->apply($lead);
        }

        if ($lead->isDirty()) {
            $changed = array_keys($lead->getDirty());
            $lead->fill(['last_activity_at' => now()])->save();

            AuditLog::record('lead.updated', $request->user(), $request, [
                'lead_id' => $lead->getKey(),
                'changed' => $changed,
            ], workspaceId: $lead->workspace_id);
        }

        return LeadResource::make($lead->load('assignedAgent:id,name,email'));
    }
}
