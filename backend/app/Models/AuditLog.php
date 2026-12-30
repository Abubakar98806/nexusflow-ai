<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Security and configuration events. actor_id is the account the action ran as;
 * impersonator_id is the super admin behind it, if any.
 */
#[Fillable(['workspace_id', 'actor_id', 'impersonator_id', 'event', 'metadata', 'ip_address', 'user_agent'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $event,
        User $actor,
        Request $request,
        array $metadata = [],
        ?User $impersonator = null,
        ?int $workspaceId = null,
    ): self {
        return self::query()->create([
            'workspace_id' => $workspaceId ?? $actor->workspace_id,
            'actor_id' => $actor->getKey(),
            'impersonator_id' => $impersonator?->getKey() ?? $actor->impersonatorId(),
            'event' => $event,
            'metadata' => $metadata ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }
}
