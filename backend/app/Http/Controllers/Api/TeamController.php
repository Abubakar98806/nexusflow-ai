<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamMemberResource;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamController extends Controller
{
    public function __construct(private WorkspaceService $workspaces) {}

    /**
     * Everyone in the workspace, by name.
     */
    public function __invoke(): AnonymousResourceCollection
    {
        return TeamMemberResource::collection($this->workspaces->members());
    }
}
