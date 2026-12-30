<?php

namespace App\Services\Workspaces;

use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Enums\WorkspaceStatus;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\WorkspaceRepositoryInterface;
use App\Services\Knowledge\DocumentIndexer;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Self-serve onboarding, and the people of the current workspace.
 */
class WorkspaceService
{
    private const SLUG_LENGTH = 60;

    public function __construct(
        private WorkspaceRepositoryInterface $workspaces,
        private UserRepositoryInterface $users,
        private WorkspaceContext $context,
        private DocumentIndexer $indexer,
        private StarterDocuments $starterDocuments,
    ) {}

    /**
     * Creates a workspace with its own slug, its owner and two starter
     * documents, all or nothing. Returns the owner.
     *
     * @param  array{workspace_name: string, name: string, email: string, password: string, industry?: string|null, timezone?: string|null}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $workspace = $this->workspaces->create([
                'name' => $data['workspace_name'],
                'slug' => $this->uniqueSlug($data['workspace_name']),
                'industry' => $data['industry'] ?? null,
                'plan' => WorkspacePlan::Starter,
                'status' => WorkspaceStatus::Trialing,
                'mrr_cents' => WorkspacePlan::Starter->listPriceCents(),
                'timezone' => $data['timezone'] ?? 'UTC',
            ]);

            $owner = $this->users->create([
                'workspace_id' => $workspace->getKey(),
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => UserRole::Admin,
                'job_title' => 'Workspace Owner',
                'password' => $data['password'],
            ]);

            $this->context->runAs($workspace, function () use ($workspace, $owner): void {
                foreach ($this->starterDocuments->for($workspace->name) as $document) {
                    $this->indexer->index($document['title'], $document['category'], $document['content'], $owner);
                }
            });

            return $owner->setRelation('workspace', $workspace);
        });
    }

    /**
     * Everyone in the current workspace, by name.
     *
     * @return Collection<int, User>
     */
    public function members(): Collection
    {
        return $this->users->membersOf($this->context->id());
    }

    private function uniqueSlug(string $name): string
    {
        $base = trim(Str::limit(Str::slug($name), self::SLUG_LENGTH, ''), '-') ?: 'workspace';
        $slug = $base;

        for ($suffix = 2; $this->workspaces->slugExists($slug); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
