<?php

namespace App\Repositories\Eloquent;

use App\Models\Workspace;
use App\Repositories\Contracts\WorkspaceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class WorkspaceRepository implements WorkspaceRepositoryInterface
{
    public function findBySlug(string $slug): ?Workspace
    {
        return Workspace::query()->where('slug', $slug)->first();
    }

    public function slugExists(string $slug): bool
    {
        return Workspace::query()->where('slug', $slug)->exists();
    }

    public function exists(): bool
    {
        return Workspace::query()->exists();
    }

    public function allWithUserCount(): Collection
    {
        return Workspace::query()->withCount('users')->orderByDesc('mrr_cents')->orderBy('id')->get();
    }

    public function create(array $attributes): Workspace
    {
        return Workspace::query()->create($attributes);
    }
}
