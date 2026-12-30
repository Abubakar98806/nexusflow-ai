<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_super_admin_acts_as_a_member_and_leaves_an_audit_trail(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $workspace = Workspace::factory()->create();
        $owner = $this->member($workspace);
        $lead = Lead::factory()->for($workspace)->create();
        $adminToken = $superAdmin->createToken('web')->plainTextToken;

        $session = $this->withToken($adminToken)
            ->postJson('/api/admin/impersonate', ['workspace_slug' => $workspace->slug])
            ->assertOk()
            ->assertJsonPath('user.id', $owner->id)
            ->assertJsonPath('impersonation.impersonator.id', $superAdmin->id);

        $trail = ['actor_id' => $owner->id, 'impersonator_id' => $superAdmin->id, 'workspace_id' => $workspace->id, 'ip_address' => '127.0.0.1'];
        $this->assertDatabaseHas('audit_logs', ['event' => 'impersonation.started', ...$trail]);

        $this->useToken($session->json('token'));
        $this->getJson('/api/me')->assertJsonPath('user.id', $owner->id)->assertJsonPath('impersonation.impersonator.email', $superAdmin->email);
        $this->patchJson("/api/leads/{$lead->id}", ['status' => 'won'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['event' => 'lead.updated', ...$trail]);

        // The borrowed session has the member's rights only.
        $this->postJson('/api/admin/impersonate', ['user_id' => $owner->id])->assertForbidden();
        $this->getJson('/api/analytics/overview')->assertJsonPath('platform', null);

        $this->useToken($adminToken);
        $this->postJson('/api/admin/stop-impersonation', ['impersonation_id' => $session->json('impersonation.id')])
            ->assertOk()
            ->assertJsonPath('ended', 1);
        $this->assertDatabaseHas('audit_logs', ['event' => 'impersonation.stopped', ...$trail]);

        $this->useToken($session->json('token'));
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_super_admins_cannot_be_impersonated_and_targets_must_exist(): void
    {
        [$first, $second] = User::factory()->superAdmin()->count(2)->create()->all();
        $workspace = Workspace::factory()->create();
        $this->member($workspace, UserRole::Agent);

        $this->signIn($first);
        $this->postJson('/api/admin/impersonate', ['user_id' => $second->id])->assertJsonValidationErrors('user_id');
        $this->postJson('/api/admin/impersonate', ['workspace_slug' => $workspace->slug])->assertJsonValidationErrors('workspace_slug');
        $this->postJson('/api/admin/impersonate', ['workspace_slug' => $workspace->slug, 'role' => 'super_admin'])->assertJsonValidationErrors('role');
        $this->postJson('/api/admin/impersonate')->assertJsonValidationErrors(['user_id', 'workspace_slug']);
        $this->postJson('/api/admin/impersonate', ['workspace_slug' => $workspace->slug, 'role' => 'agent'])->assertOk();
    }

    private function useToken(string $token): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($token);
    }
}
