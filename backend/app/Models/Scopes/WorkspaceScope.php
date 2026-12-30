<?php

namespace App\Models\Scopes;

use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class WorkspaceScope implements Scope
{
    /**
     * Constrain the query to the resolved workspace.
     *
     * Bypassed (super admin) contexts see every workspace. An enforcing context
     * without a workspace fails closed and matches no rows.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(WorkspaceContext::class);

        if ($context->isBypassed()) {
            return;
        }

        if ($context->hasWorkspace()) {
            $builder->where($model->qualifyColumn('workspace_id'), $context->id());

            return;
        }

        if ($context->isEnforcing()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
