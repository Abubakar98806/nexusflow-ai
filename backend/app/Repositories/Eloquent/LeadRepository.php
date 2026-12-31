<?php

namespace App\Repositories\Eloquent;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Repositories\Contracts\LeadRepositoryInterface;
use App\Support\TextSearch;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LeadRepository implements LeadRepositoryInterface
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return Lead::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => TextSearch::apply($query, ['name', 'email', 'company'], $search))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when(filter_var($filters['open'] ?? false, FILTER_VALIDATE_BOOLEAN), fn ($query) => $query->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost]))
            ->when($filters['sentiment'] ?? null, fn ($query, string $sentiment) => $query->where('sentiment', $sentiment))
            ->when($filters['intent'] ?? null, fn ($query, string $intent) => $query->where('intent', $intent))
            ->when($filters['assigned_agent_id'] ?? null, fn ($query, int|string $id) => $query->where('assigned_agent_id', $id))
            ->when($filters['min_score'] ?? null, fn ($query, int|string $score) => $query->where('score', '>=', $score))
            ->with('assignedAgent:id,name,email')
            ->orderBy($filters['sort'] ?? 'score', $filters['direction'] ?? 'desc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function find(int $id): ?Lead
    {
        return Lead::query()->find($id);
    }

    public function findByEmail(string $email): ?Lead
    {
        return Lead::query()->where('email', $email)->first();
    }

    public function save(Lead $lead): void
    {
        $lead->save();
    }

    public function loadAssignedAgent(Lead $lead): Lead
    {
        return $lead->load('assignedAgent:id,name,email');
    }

    public function update(Lead $lead, array $attributes): void
    {
        $lead->fill($attributes)->save();
    }

    public function openLeadsPerAgent(array $agentIds, Lead $except): Collection
    {
        return Lead::query()
            ->whereIn('assigned_agent_id', $agentIds)
            ->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost])
            ->whereKeyNot($except->getKey())
            ->selectRaw('assigned_agent_id, count(*) as open_leads')
            ->groupBy('assigned_agent_id')
            ->pluck('open_leads', 'assigned_agent_id');
    }

    public function totals(int $hotScore): object
    {
        return Lead::query()
            ->toBase()
            ->selectRaw('count(*) as total, avg(score) as score')
            ->selectRaw(
                'sum(case when score >= ? and status not in (?, ?) then 1 else 0 end) as hot',
                [$hotScore, LeadStatus::Won->value, LeadStatus::Lost->value],
            )
            ->selectRaw(
                'sum(case when status not in (?, ?) then deal_value_cents else 0 end) as pipeline',
                [LeadStatus::Won->value, LeadStatus::Lost->value],
            )
            ->first();
    }

    public function countBetween(CarbonInterface $from, CarbonInterface $until): int
    {
        return Lead::query()->where('created_at', '>=', $from)->where('created_at', '<', $until)->count();
    }

    public function countsBy(string $column): Collection
    {
        return Lead::query()
            ->toBase()
            ->selectRaw("{$column} as label, count(*) as total")
            ->groupBy($column)
            ->pluck('total', 'label')
            ->map(fn (int|string $total): int => (int) $total);
    }
}
