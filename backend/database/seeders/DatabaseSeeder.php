<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Enums\TriggerType;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workflow;
use App\Models\Workspace;
use App\Services\Knowledge\DocumentIndexer;
use App\Services\Leads\LeadScorer;
use App\Support\WorkspaceContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * The platform owner and two customer workspaces with 60 days of activity.
 * Also runs in production, so it must not use Faker or factories.
 */
class DatabaseSeeder extends Seeder
{
    private const MIN_PRODUCTION_PASSWORD_LENGTH = 12;

    public function __construct(
        private WorkspaceContext $context,
        private DocumentIndexer $indexer,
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

        $this->refuseWeakPasswords();

        DB::transaction(function (): void {

            User::query()->create([
                'name' => 'Helena Marsh',
                'email' => 'admin@nexusflow.example',
                'role' => UserRole::SuperAdmin,
                'job_title' => 'Platform Owner',
                'password' => Hash::make(config('nexusflow.seed_owner_password')),
            ]);

            $password = Hash::make(config('nexusflow.seed_user_password'));

            foreach ([VanguardLogistics::class, FinBridgeCapital::class] as $blueprint) {
                $this->seedWorkspace(new $blueprint, $password);
            }
        });
    }

    /**
     * The email addresses of the seeded accounts are public, so on a server
     * their passwords must not be.
     *
     * @throws RuntimeException
     */
    private function refuseWeakPasswords(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        $owner = config('nexusflow.seed_owner_password');
        $member = config('nexusflow.seed_user_password');

        if ($owner === $member || min(strlen($owner), strlen($member)) < self::MIN_PRODUCTION_PASSWORD_LENGTH) {
            throw new RuntimeException(sprintf(
                'Set SEED_OWNER_PASSWORD and SEED_USER_PASSWORD to two different passwords of at least %d characters before seeding in production.',
                self::MIN_PRODUCTION_PASSWORD_LENGTH,
            ));
        }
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
                $this->indexer
                    ->index(
                        $document['title'],
                        $document['category'],
                        file_get_contents(__DIR__."/content/{$document['file']}"),
                        $users->firstWhere('name', $document['author']),
                    )
                    ->forceFill(['created_at' => now()->subDays(120 - $position * 9), 'updated_at' => now()->subDays(1 + $position * 4)])
                    ->save();
            }

            foreach ($blueprint->leads() as $position => $lead) {
                $this->seedLead($lead, $position, $agents->all());
            }

            foreach ($blueprint->workflows() as $workflow) {
                Workflow::query()->create([
                    ...$workflow,
                    'created_by' => $owner->getKey(),
                    'webhook_token' => $workflow['trigger_type'] === TriggerType::Webhook ? Workflow::newWebhookToken() : null,
                ]);
            }

            $this->history->seed($blueprint, [...$agents, $owner]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<User>  $agents
     */
    private function seedLead(array $attributes, int $position, array $agents): void
    {
        // The list starts with the latest lead, and more leads arrive every month.
        $createdAt = now()->subDays(1 + (int) round($position ** 1.25))->setTime(8 + $position % 9, $position * 7 % 60);
        $isUnassigned = $attributes['status'] === LeadStatus::New;

        $lead = $this->scorer->apply(new Lead([
            ...$attributes,
            'assigned_agent_id' => $isUnassigned ? null : $agents[$position % count($agents)]->getKey(),
            'last_activity_at' => $createdAt->copy()->addHours(5 + $position % 20),
        ]));

        $lead->forceFill(['created_at' => $createdAt])->save();
    }
}
