<?php

namespace App\Repositories\Contracts;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Users are not limited to the current workspace: sign-in happens before one is
 * known, and super admins have none. Methods about colleagues take a workspace id.
 */
interface UserRepositoryInterface
{
    public function find(int $id): ?User;

    /**
     * With their workspace. Fails when the user does not exist.
     */
    public function findWithWorkspace(int $id): User;

    /**
     * With their workspace.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Someone who belongs to a workspace, never a super admin.
     */
    public function findMember(int $id): ?User;

    /**
     * The longest-standing member with this role in the workspace with this slug.
     */
    public function findMemberByRole(string $workspaceSlug, UserRole $role): ?User;

    /**
     * Everyone in the workspace, by name.
     *
     * @return Collection<int, User>
     */
    public function membersOf(int $workspaceId): Collection;

    /**
     * Longest-standing first.
     *
     * @return Collection<int, User>
     */
    public function membersWithRole(int $workspaceId, UserRole $role): Collection;

    public function findInWorkspace(int $workspaceId, int $id): ?User;

    public function findInWorkspaceByEmail(int $workspaceId, string $email): ?User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    /**
     * Sets the last sign-in to now.
     */
    public function touchLastLogin(User $user): void;
}
