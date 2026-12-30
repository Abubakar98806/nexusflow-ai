<?php

namespace App\Support;

use App\Models\Workspace;

/**
 * Holds the workspace the current request (or job) is operating on.
 *
 * The WorkspaceScope reads this to constrain every workspace-owned query. When the
 * context is "enforcing" and no workspace has been resolved, workspace-owned queries
 * fail closed and return no rows instead of leaking cross-workspace data.
 */
class WorkspaceContext
{
    private ?Workspace $workspace = null;

    private bool $bypassed = false;

    public function __construct(private bool $enforcing = false) {}

    public function set(Workspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->bypassed = false;
    }

    /**
     * Disable workspace filtering for a super admin working across the platform.
     */
    public function bypass(): void
    {
        $this->workspace = null;
        $this->bypassed = true;
    }

    public function clear(): void
    {
        $this->workspace = null;
        $this->bypassed = false;
    }

    public function workspace(): ?Workspace
    {
        return $this->workspace;
    }

    public function id(): ?int
    {
        return $this->workspace?->getKey();
    }

    public function hasWorkspace(): bool
    {
        return $this->workspace !== null;
    }

    public function isBypassed(): bool
    {
        return $this->bypassed;
    }

    public function isEnforcing(): bool
    {
        return $this->enforcing;
    }

    public function enforce(bool $enforcing = true): void
    {
        $this->enforcing = $enforcing;
    }

    /**
     * Run the callback as the given workspace, restoring the previous state after.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runAs(Workspace $workspace, callable $callback): mixed
    {
        [$previousWorkspace, $previousBypass] = [$this->workspace, $this->bypassed];

        $this->set($workspace);

        try {
            return $callback();
        } finally {
            $this->workspace = $previousWorkspace;
            $this->bypassed = $previousBypass;
        }
    }
}
