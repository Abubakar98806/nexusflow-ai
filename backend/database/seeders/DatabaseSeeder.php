<?php

namespace Database\Seeders;

use App\Actions\IndexKnowledgeDocument;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workflow;
use App\Models\Workspace;
use App\Services\Leads\LeadScorer;
use App\Support\WorkspaceContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The platform owner and two customer workspaces with 30 days of activity.
 * Also runs in production, so it must not use Faker or factories.
 */
class DatabaseSeeder extends Seeder
{
    public function __construct(
        private WorkspaceContext $context,
        private IndexKnowledgeDocument $indexDocument,
        private LeadScorer $scorer,
        private HistorySeeder $history,
    ) {}

    /**
     * Seed the application's database, all or nothing.
     */
    public function run(): void
    {
        if (User::query()->where('role', UserRole::SuperAdmin)->exists()) {
            $this->command?->info('The workspaces are already seeded; nothing to do.');

            return;
        }

        DB::transaction(function (): void {
            $password = Hash::make(config('nexusflow.seed_user_password'));

            User::query()->create([
                'name' => 'Helena Marsh',
                'email' => 'admin@nexusflow.example',
                'role' => UserRole::SuperAdmin,
                'job_title' => 'Platform Owner',
                'password' => $password,
            ]);

            foreach ([VanguardLogistics::class, FinBridgeCapital::class] as $blueprint) {
                $this->seedWorkspace(new $blueprint, $password);
            }
        });
    }

    private function seedWorkspace(WorkspaceBlueprint $blueprint, string $password): void
    {
        $workspace = Workspace::query()->create($blueprint->workspace());
        $workspace->forceFill(['created_at' => now()->subMonths(8)])->save();

        $this->context->runAs($workspace, function () use ($blueprint, $workspace, $password): void {
            $users = collect($blueprint->users())->map(fn (array $user): User => User::query()->create([
                ...$user,
                'workspace_id' => $workspace->getKey(),
                'password' => $password,
            ]));
            $owner = $users->firstWhere('role', UserRole::Admin);
            $agents = $users->where('role', UserRole::Agent)->values();

            foreach ($blueprint->documents() as $position => $document) {
                $this->indexDocument
                    ->handle($document['title'], $document['category'], file_get_contents(__DIR__."/content/{$document['file']}"), $owner)
                    ->forceFill(['created_at' => now()->subDays(90 - $position * 7), 'updated_at' => now()->subDays(21 - $position * 6)])
                    ->save();
            }

            foreach ($blueprint->leads() as $position => $lead) {
                $this->seedLead($lead, $position, $agents->all());
            }

            foreach ($blueprint->workflows() as $workflow) {
                Workflow::query()->create([...$workflow, 'created_by' => $owner->getKey()]);
            }

            $this->history->seed($blueprint, $agents->all());
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<User>  $agents
     */
    private function seedLead(array $attributes, int $position, array $agents): void
    {
        $createdAt = now()->subDays(2 + $position * 3)->setTime(8 + $position % 9, $position * 7 % 60);
        $isUnassigned = $attributes['status'] === LeadStatus::New;

        $lead = $this->scorer->apply(new Lead([
            ...$attributes,
            'assigned_agent_id' => $isUnassigned ? null : $agents[$position % count($agents)]->getKey(),
            'last_activity_at' => $createdAt->copy()->addHours(5 + $position % 20),
        ]));

        $lead->forceFill(['created_at' => $createdAt])->save();
    }
}
