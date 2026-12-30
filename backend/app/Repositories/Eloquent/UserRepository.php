<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function find(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findWithWorkspace(int $id): User
    {
        return User::query()->with('workspace')->findOrFail($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->with('workspace')->first();
    }

    public function findMember(int $id): ?User
    {
        return $this->firstMember(User::query()->whereKey($id));
    }

    public function findMemberByRole(string $workspaceSlug, UserRole $role): ?User
    {
        return $this->firstMember(User::query()
            ->where('role', $role)
            ->whereRelation('workspace', 'slug', $workspaceSlug));
    }

    public function membersOf(int $workspaceId): Collection
    {
        return $this->inWorkspace($workspaceId)->orderBy('name')->orderBy('id')->get();
    }

    public function membersWithRole(int $workspaceId, UserRole $role): Collection
    {
        return $this->inWorkspace($workspaceId)->where('role', $role)->orderBy('id')->get();
    }

    public function findInWorkspace(int $workspaceId, int $id): ?User
    {
        return $this->inWorkspace($workspaceId)->find($id);
    }

    public function findInWorkspaceByEmail(int $workspaceId, string $email): ?User
    {
        return $this->inWorkspace($workspaceId)->where('email', $email)->first();
    }

    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    public function touchLastLogin(User $user): void
    {
        $user->forceFill(['last_login_at' => now()])->save();
    }

    /**
     * Users carry no workspace scope, so the filter is explicit.
     *
     * @return Builder<User>
     */
    private function inWorkspace(int $workspaceId): Builder
    {
        return User::query()->where('workspace_id', $workspaceId);
    }

    /**
     * @param  Builder<User>  $query
     */
    private function firstMember(Builder $query): ?User
    {
        return $query
            ->where('role', '!=', UserRole::SuperAdmin)
            ->whereNotNull('workspace_id')
            ->with('workspace')
            ->orderBy('id')
            ->first();
    }
}
