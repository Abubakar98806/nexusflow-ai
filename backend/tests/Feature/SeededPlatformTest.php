<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\KnowledgeDocument;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\Workspace;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_seeder_creates_the_promised_content_once(): void
    {
        $this->artisan('nexusflow:seed-if-empty')->assertSuccessful();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['vanguard-logistics', 'finbridge-capital'], Workspace::query()->orderBy('id')->pluck('slug')->all());
        $this->assertSame(['pro', 'enterprise'], Workspace::query()->orderBy('id')->get()->map(fn ($workspace) => $workspace->plan->value)->all());
        $this->assertSame(16, KnowledgeDocument::query()->has('chunks')->count());
        $this->assertSame(5, Workflow::query()->count());
        $this->assertSame(42, Lead::query()->count());
        $this->assertGreaterThan(50, AiConversation::query()->count());
        $this->assertSame((int) Workflow::query()->sum('runs_count'), WorkflowRun::query()->count());
        // Building the history must not leave its side effects behind.
        $this->assertSame(0, Lead::query()->whereNotNull('notes')->count());
        $this->assertSame('array', config('mail.default'));
    }

    public function test_a_production_server_is_not_seeded_with_known_passwords(): void
    {
        Workspace::query()->delete();
        User::query()->delete();
        $this->app->detectEnvironment(fn (): string => 'production');

        config(['nexusflow.seed_owner_password' => 'password', 'nexusflow.seed_user_password' => 'password']);
        $this->artisan('nexusflow:seed-if-empty')->assertFailed();
        config(['nexusflow.seed_owner_password' => 'same-long-password', 'nexusflow.seed_user_password' => 'same-long-password']);
        $this->artisan('nexusflow:seed-if-empty')->assertFailed();
        $this->assertDatabaseCount('users', 0);

        config(['nexusflow.seed_owner_password' => 'owner-long-password']);
        $this->artisan('nexusflow:seed-if-empty')->assertSuccessful();
        $this->postJson('/api/login', ['email' => 'admin@nexusflow.example', 'password' => 'same-long-password'])->assertUnprocessable();
        $this->postJson('/api/login', ['email' => 'admin@nexusflow.example', 'password' => 'owner-long-password'])->assertOk();
    }

    public function test_every_seeded_account_can_sign_in_and_read_its_analytics(): void
    {
        foreach (User::query()->pluck('email') as $email) {
            $this->app['auth']->forgetGuards();
            $token = $this->postJson('/api/login', ['email' => $email, 'password' => 'password'])->assertOk()->json('token');
            $this->withToken($token)->getJson('/api/analytics/overview')->assertOk();
        }
    }

    public function test_analytics_match_the_stored_history(): void
    {
        $workspace = Workspace::query()->where('slug', 'finbridge-capital')->sole();
        $conversations = AiConversation::query()->where('workspace_id', $workspace->id)->where('created_at', '>=', now()->startOfDay()->subDays(29));
        $total = $conversations->count();
        $resolved = (clone $conversations)->where('status', 'resolved')->count();

        $overview = $this->signIn(User::query()->where('email', 'robert.hale@finbridge-capital.example')->sole())
            ->getJson('/api/analytics/overview')
            ->assertOk()
            ->assertJsonPath('ai.conversations', $total)
            ->assertJsonPath('ai.deflection_rate', round($resolved / $total * 100, 1))
            ->assertJsonPath('leads.total', 12)
            ->assertJsonPath('platform', null)
            ->assertJsonCount(30, 'daily');

        $daily = $overview->collect('daily');
        $this->assertSame($total, $daily->sum('conversations'));
        $this->assertSame($overview->json('ai.token_usage.total'), $daily->sum('tokens'));
        $this->assertSame($overview->json('workflows.executions'), $daily->sum('workflow_executions'));
        $this->assertGreaterThan(0, $overview->json('ai.avg_response_latency_ms'));

        $previous = AiConversation::query()->where('workspace_id', $workspace->id)->whereBetween('created_at', [now()->startOfDay()->subDays(59), now()->startOfDay()->subDays(29)->subSecond()])->count();
        $overview->assertJsonPath('previous.ai.conversations', $previous)
            ->assertJsonPath('leads.added', Lead::query()->where('workspace_id', $workspace->id)->where('created_at', '>=', now()->startOfDay()->subDays(29))->count());

        $this->getJson('/api/analytics/overview?days=7')->assertJsonCount(7, 'daily');
        $this->getJson('/api/analytics/overview?days=900')->assertJsonValidationErrors('days');
    }

    public function test_only_the_platform_owner_sees_revenue(): void
    {
        Workspace::factory()->suspended()->create(['mrr_cents' => 5_000_000]);

        $this->signIn(User::query()->where('email', 'admin@nexusflow.example')->sole())
            ->getJson('/api/analytics/overview')
            ->assertOk()
            ->assertJsonPath('platform.mrr', 8149)
            ->assertJsonPath('platform.arr', 97788)
            ->assertJsonPath('platform.workspaces_total', 3)
            ->assertJsonPath('platform.workspaces_paying', 2)
            ->assertJsonPath('platform.workspaces.1.slug', 'finbridge-capital')
            ->assertJsonPath('leads.total', 42);
    }

    public function test_the_seeded_workflows_pass_the_api_validation_and_run(): void
    {
        $payloads = [
            'Website Enquiry Intake' => fn (): array => ['name' => 'Ada Brooks', 'email' => 'ada@brooks-paper.example', 'company' => 'Brooks Paper', 'message' => 'What does storage cost per pallet?'],
            'Unanswered Question Handover' => fn (): array => ['question' => 'Do you sell trucks?', 'asked_by' => 'Tom Lindqvist'],
            'High-Intent Lead Routing' => fn (): array => ['lead_id' => Lead::query()->orderByDesc('score')->whereRelation('workspace', 'slug', 'vanguard-logistics')->value('id')],
            'Delayed Shipment Response' => fn (): array => ['customer' => 'Lumen Lighting', 'shipment_reference' => 'VL-1', 'message' => 'Our Priority Express shipment was late, what credit do we get?'],
            'Compliance Inquiry Triage' => fn (): array => ['client' => 'Kestrel Software', 'question' => 'How are identity documents stored?'],
        ];

        foreach (Workspace::query()->get() as $workspace) {
            $this->signIn(User::query()->where('workspace_id', $workspace->id)->where('role', 'admin')->sole());

            foreach ($this->getJson('/api/workflows')->json('data') as $workflow) {
                $this->putJson("/api/workflows/{$workflow['id']}", ['nodes' => $workflow['nodes'], 'edges' => $workflow['edges']])->assertOk();
                $this->postJson("/api/workflows/{$workflow['id']}/execute", ['payload' => $payloads[$workflow['name']]()])
                    ->assertOk()
                    ->assertJsonPath('data.status', 'completed');
            }
        }
    }

    public function test_no_placeholder_wording_reaches_clients(): void
    {
        $this->signIn(User::query()->where('email', 'admin@nexusflow.example')->sole());

        $documents = KnowledgeDocument::query()->pluck('id')->map(fn (int $id): string => "/api/knowledge/{$id}");

        foreach (['/api/ping', '/api/me', '/api/knowledge', '/api/workflows', '/api/leads?per_page=100', '/api/analytics/overview', ...$documents] as $uri) {
            $this->assertDoesNotMatchRegularExpression('/\b(demo|sandbox|test|testing|lorem|dummy)\b/i', $this->getJson($uri)->assertOk()->getContent(), $uri);
        }

        foreach (glob(database_path('seeders/content/*.md')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/\b(demo|sandbox|test|testing|lorem|dummy)\b/i', file_get_contents($file), $file);
        }
    }
}
