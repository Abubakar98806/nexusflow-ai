<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamMemberResource;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamController extends Controller
{
    /**
     * Everyone in the workspace, by name.
     */
    public function __invoke(WorkspaceContext $context): AnonymousResourceCollection
    {
        // Users have no workspace scope, so the filter is explicit.
        $members = User::query()
            ->where('workspace_id', $context->id())
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return TeamMemberResource::collection($members);
    }
}
