<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workflow;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $own;

    private Workspace $other;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->own, $this->other] = Workspace::factory()->count(2)->create()->all();
    }

    public function test_the_header_must_match_the_members_workspace(): void
    {
        $this->signIn($this->member($this->own));

        $this->getJson('/api/leads', ['X-Workspace-Slug' => $this->own->slug])->assertOk();
        $this->getJson('/api/leads', ['X-Workspace-Slug' => $this->other->slug])->assertForbidden();
        $this->getJson('/api/leads', ['X-Workspace-Slug' => 'does-not-exist'])->assertForbidden();
    }

    public function test_lists_show_only_the_own_workspace(): void
    {
        foreach ([$this->own, $this->other] as $workspace) {
            Lead::factory()->for($workspace)->create();
            Workflow::factory()->for($workspace)->create();
            $this->indexDocument($workspace, "Policy of {$workspace->id}", 'Refunds take five days.');
        }

        $this->signIn($this->member($this->own, UserRole::Viewer));

        foreach (['/api/leads', '/api/workflows', '/api/knowledge'] as $uri) {
            $this->getJson($uri)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.workspace_id', $this->own->id);
        }

        $this->getJson('/api/analytics/overview')
            ->assertJsonPath('leads.total', 1)
            ->assertJsonPath('knowledge.documents', 1);
    }

    public function test_records_of_another_workspace_do_not_exist_for_a_member(): void
    {
        $lead = Lead::factory()->for($this->other)->create();
        $workflow = Workflow::factory()->for($this->other)->create();
        $document = $this->indexDocument($this->other, 'Policy', 'Refunds take five days.');

        $this->signIn($this->member($this->own));

        $this->patchJson("/api/leads/{$lead->id}", ['status' => 'won'])->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
        $this->putJson("/api/workflows/{$workflow->id}", ['name' => 'Taken over'])->assertNotFound();
        $this->postJson("/api/workflows/{$workflow->id}/execute")->assertNotFound();
        $this->getJson("/api/knowledge/{$document->id}")->assertNotFound();
        $this->deleteJson("/api/knowledge/{$document->id}")->assertNotFound();

        $this->assertModelExists($document);
        $this->assertDatabaseCount('workflow_runs', 0);
    }

    public function test_answers_never_use_another_workspaces_documents(): void
    {
        $this->indexDocument($this->other, 'Refund Policy', 'Refunds are paid within five business days.');

        $this->signIn($this->member($this->own))
            ->postJson('/api/ai/ask', ['question' => 'When are refunds paid?'])
            ->assertOk()
            ->assertJsonPath('grounded', false)
            ->assertJsonPath('citations', []);
    }

    public function test_a_super_admin_reads_across_workspaces_or_picks_one(): void
    {
        Lead::factory()->for($this->own)->create();
        $lead = Lead::factory()->for($this->other)->create();

        $this->signIn(User::factory()->superAdmin()->create());

        $this->getJson('/api/leads')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/leads', ['X-Workspace-Slug' => $this->other->slug])->assertJsonCount(1, 'data');
        $this->getJson('/api/leads', ['X-Workspace-Slug' => 'does-not-exist'])->assertNotFound();

        $this->patchJson("/api/leads/{$lead->id}", ['status' => 'won'])->assertUnprocessable();
        $this->patchJson("/api/leads/{$lead->id}", ['status' => 'won'], ['X-Workspace-Slug' => $this->own->slug])->assertNotFound();
        $this->patchJson("/api/leads/{$lead->id}", ['status' => 'won'], ['X-Workspace-Slug' => $this->other->slug])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['event' => 'lead.updated', 'workspace_id' => $this->other->id]);
    }

    public function test_queries_without_a_workspace_match_nothing_during_requests(): void
    {
        Lead::factory()->for($this->own)->create();
        app(WorkspaceContext::class)->enforce();

        $this->assertSame(0, Lead::query()->count());
    }

    /**
     * @return array<string, array{0: UserRole, 1: list<string>}>
     */
    public static function permissions(): array
    {
        return [
            'viewer' => [UserRole::Viewer, []],
            'agent' => [UserRole::Agent, ['add document', 'ask', 'read conversations', 'see the team', 'update lead', 'execute']],
            'admin' => [UserRole::Admin, ['add document', 'ask', 'read conversations', 'see the team', 'update lead', 'execute', 'delete document', 'create workflow', 'update workflow']],
        ];
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('permissions')]
    public function test_roles_limit_what_a_member_can_change(UserRole $role, array $allowed): void
    {
        $lead = Lead::factory()->for($this->own)->create();
        $workflow = Workflow::factory()->for($this->own)->create();
        $document = $this->indexDocument($this->own, 'Policy', 'Refunds take five days.');
        $guide = $this->indexDocument($this->own, 'Guide', 'The desk opens at nine.');

        $this->signIn($this->member($this->own, $role));

        foreach ([
            'add document' => ['POST', '/api/knowledge'],
            'ask' => ['POST', '/api/ai/ask'],
            'read conversations' => ['GET', '/api/ai/conversations'],
            'see the team' => ['GET', '/api/team'],
            'update lead' => ['PATCH', "/api/leads/{$lead->id}"],
            'execute' => ['POST', "/api/workflows/{$workflow->id}/execute"],
            'create workflow' => ['POST', '/api/workflows'],
            'update workflow' => ['PUT', "/api/workflows/{$workflow->id}"],
            'delete document' => ['DELETE', "/api/knowledge/{$document->id}"],
        ] as $action => [$method, $uri]) {
            $status = $this->json($method, $uri)->status();

            in_array($action, $allowed, true)
                ? $this->assertNotSame(403, $status, "{$role->value} should be able to: {$action}")
                : $this->assertSame(403, $status, "{$role->value} should not be able to: {$action}");
        }

        foreach (['/api/me', '/api/knowledge', "/api/knowledge/{$guide->id}", '/api/workflows', '/api/leads', '/api/analytics/overview'] as $uri) {
            $this->getJson($uri)->assertOk();
        }

        $this->postJson('/api/admin/impersonate', ['workspace_slug' => $this->other->slug])->assertForbidden();
        $this->postJson('/api/admin/stop-impersonation')->assertForbidden();
    }
}
