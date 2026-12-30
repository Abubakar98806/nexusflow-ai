<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_signs_in_and_reads_their_session(): void
    {
        $user = $this->member(Workspace::factory()->create(), UserRole::Agent);

        $token = $this->postJson('/api/login', ['email' => strtoupper($user->email), 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.role', 'agent')
            ->assertJsonPath('workspace.slug', $user->workspace->slug)
            ->assertJsonPath('impersonation', null)
            ->assertJsonMissingPath('user.password')
            ->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('workspace.id', $user->workspace_id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.signed_in', 'actor_id' => $user->id, 'ip_address' => '127.0.0.1']);
    }

    public function test_the_audit_log_records_the_client_behind_the_hosting_proxies(): void
    {
        $user = $this->member(Workspace::factory()->create());

        $this->withServerVariables(['REMOTE_ADDR' => '10.201.4.7'])
            ->withHeader('X-Forwarded-For', '1.2.3.4, 81.2.69.142, 172.68.10.20')
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', ['event' => 'user.signed_in', 'ip_address' => '81.2.69.142']);
    }

    public function test_wrong_credentials_get_the_same_answer_for_known_and_unknown_accounts(): void
    {
        $user = $this->member(Workspace::factory()->create());

        $known = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'incorrect'])->assertUnprocessable();
        $unknown = $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'incorrect'])->assertUnprocessable();

        $this->assertSame($known->json(), $unknown->json());
    }

    public function test_repeated_sign_in_attempts_are_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'incorrect'])->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'incorrect'])->assertTooManyRequests();
    }

    public function test_registration_creates_a_workspace_its_owner_and_two_starter_documents(): void
    {
        $existing = Workspace::factory()->create(['slug' => 'bluepeak-energy']);

        $response = $this->postJson('/api/register', [
            'workspace_name' => 'BluePeak Energy',
            'name' => 'Nora Fields',
            'email' => 'Nora@BluePeak.example',
            'password' => 'a-long-password',
        ])
            ->assertCreated()
            ->assertJsonPath('workspace.slug', 'bluepeak-energy-2')
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('user.email', 'nora@bluepeak.example');

        $workspaceId = $response->json('workspace.id');
        $documents = KnowledgeDocument::query()->where('workspace_id', $workspaceId)->withCount('chunks')->get();
        $this->assertNotSame($existing->id, $workspaceId);
        $this->assertCount(2, $documents);
        $this->assertTrue($documents->every(fn (KnowledgeDocument $document): bool => $document->chunks_count > 1));

        $this->withToken($response->json('token'))
            ->postJson('/api/ai/ask', ['question' => 'What is the first response target for urgent priority?'])
            ->assertOk()
            ->assertJsonPath('grounded', true)
            ->assertJsonPath('citations.0.document_title', 'Customer Support Guidelines');
    }

    public function test_registration_rejects_a_taken_email_and_a_short_password(): void
    {
        $user = $this->member(Workspace::factory()->create());

        $this->postJson('/api/register', [
            'workspace_name' => 'Another Company', 'name' => 'Someone', 'email' => $user->email, 'password' => 'short',
        ])->assertJsonValidationErrors(['email', 'password']);

        $this->assertDatabaseMissing('workspaces', ['name' => 'Another Company']);
    }

    public function test_signing_out_revokes_the_token(): void
    {
        $user = $this->member(Workspace::factory()->create());
        $this->signIn($user)->postJson('/api/logout')->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_a_suspended_workspace_is_locked_out(): void
    {
        $user = User::factory()->for(Workspace::factory()->suspended())->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertPaymentRequired();
        $this->signIn($user)->getJson('/api/leads')->assertPaymentRequired();
        $this->postJson('/api/logout')->assertOk();
    }

    public function test_every_private_endpoint_needs_a_token(): void
    {
        foreach ([
            ['GET', '/api/me'], ['POST', '/api/logout'], ['GET', '/api/knowledge'], ['POST', '/api/knowledge'],
            ['DELETE', '/api/knowledge/1'], ['POST', '/api/ai/ask'], ['GET', '/api/workflows'], ['POST', '/api/workflows'],
            ['PUT', '/api/workflows/1'], ['POST', '/api/workflows/1/execute'], ['GET', '/api/leads'], ['PATCH', '/api/leads/1'],
            ['GET', '/api/analytics/overview'], ['POST', '/api/admin/impersonate'], ['POST', '/api/admin/stop-impersonation'],
        ] as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
            // Also without an Accept header, where Laravel would otherwise redirect.
            $this->call($method, $uri)->assertUnauthorized();
        }
    }
}
