<?php

namespace App\Models\Concerns;

use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Isolates a model's rows per workspace via a global scope and stamps the
 * current workspace onto new rows.
 *
 * @mixin Model
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(function (Model $model): void {
            $context = app(WorkspaceContext::class);

            if (! $context->hasWorkspace()) {
                return;
            }

            if ($model->getAttribute('workspace_id') === null) {
                $model->setAttribute('workspace_id', $context->id());

                return;
            }

            if ((int) $model->getAttribute('workspace_id') !== $context->id()) {
                throw new LogicException(sprintf(
                    'Refusing to create %s for workspace %s while acting as workspace %s.',
                    $model::class,
                    $model->getAttribute('workspace_id'),
                    $context->id(),
                ));
            }
        });
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
