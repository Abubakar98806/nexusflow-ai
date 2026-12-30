<?php

namespace App\Repositories\Contracts;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Collection;

interface WorkspaceRepositoryInterface
{
    public function findBySlug(string $slug): ?Workspace;

    public function slugExists(string $slug): bool;

    /**
     * Whether there is any workspace at all.
     */
    public function exists(): bool;

    /**
     * Every workspace with its number of users, highest revenue first. For super
     * admins only.
     *
     * @return Collection<int, Workspace>
     */
    public function allWithUserCount(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Workspace;
}
