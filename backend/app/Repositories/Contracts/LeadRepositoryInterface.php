<?php

namespace App\Repositories\Contracts;

use App\Models\Lead;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Limited to the current workspace.
 */
interface LeadRepositoryInterface
{
    /**
     * With the assigned agent. Highest score first unless another sort is chosen.
     * search looks in the name, the email and the company.
     *
     * @param  array{search?: string|null, status?: string|null, sentiment?: string|null, intent?: string|null, assigned_agent_id?: int|string|null, min_score?: int|string|null, sort?: string|null, direction?: string|null}  $filters
     * @return LengthAwarePaginator<int, Lead>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    public function find(int $id): ?Lead;

    public function findByEmail(string $email): ?Lead;

    /**
     * Stores a new lead or the changes made to an existing one.
     */
    public function save(Lead $lead): void;

    public function loadAssignedAgent(Lead $lead): Lead;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Lead $lead, array $attributes): void;

    /**
     * How many leads each agent still has open, not counting the given one.
     * Agents without open leads are missing.
     *
     * @param  list<int>  $agentIds
     * @return Collection<int, int|string> Agent id => open leads.
     */
    public function openLeadsPerAgent(array $agentIds, Lead $except): Collection;

    /**
     * hot counts open leads from this score up; pipeline is the value in cents
     * of the open leads. Open means neither won nor lost.
     *
     * @return object{total: int|string, score: mixed, hot: int|string|null, pipeline: int|string|null}
     */
    public function totals(int $hotScore): object;

    /**
     * Leads that arrived from the first moment up to, but not including, the second.
     */
    public function countBetween(CarbonInterface $from, CarbonInterface $until): int;

    /**
     * @param  'status'|'sentiment'|'intent'  $column
     * @return Collection<string, int> Value => number of leads.
     */
    public function countsBy(string $column): Collection;
}
