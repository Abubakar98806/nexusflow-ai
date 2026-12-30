<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use Illuminate\Support\Str;

/**
 * Writes security and configuration events to the audit log.
 */
class AuditService
{
    public function __construct(private AuditLogRepositoryInterface $auditLogs) {}

    /**
     * The address and the browser are those of the current request. The
     * workspace is the actor's unless another one is given.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $event,
        User $actor,
        array $metadata = [],
        ?User $impersonator = null,
        ?int $workspaceId = null,
    ): AuditLog {
        return $this->auditLogs->create([
            'workspace_id' => $workspaceId ?? $actor->workspace_id,
            'actor_id' => $actor->getKey(),
            'impersonator_id' => $impersonator?->getKey() ?? $actor->impersonatorId(),
            'event' => $event,
            'metadata' => $metadata ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
        ]);
    }
}
