<?php

namespace Tests\Feature;

use App\Enums\TriggerType;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\Workspace;
use App\Services\Workflows\OutboundUrlGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Workflows that start by themselves, and the history of their runs.
 */
class AutomationTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        $this->admin = $this->member($this->workspace);
        $this->signIn($this->admin);
    }

    public function test_a_new_lead_starts_the_workflows_waiting_for_one(): void
    {
        $agent = $this->member($this->workspace, UserRole::Agent);
        $routing = $this->workflow(TriggerType::LeadCreated, [$this->node('assign', 'assign_lead')]);
        $this->workflow(TriggerType::LeadCreated, [$this->node('note', 'update_lead', ['note' => 'No'])], ['is_active' => false]);
        $this->workflow(TriggerType::LeadUpdated, [$this->node('note', 'update_lead', ['note' => 'No'])]);
        $foreign = $this->workflow(TriggerType::LeadCreated, [], ['workspace_id' => Workspace::factory()->create()->id]);

        $id = $this->postJson('/api/leads', ['name' => 'Ada Brooks', 'email' => 'ada@brooks.example', 'company' => 'Brooks Paper'])
            ->assertCreated()
            ->json('data.id');

        $run = WorkflowRun::query()->sole();
        $this->assertSame($routing->id, $run->workflow_id);
        $this->assertSame(['lead_id' => $id], $run->trigger_payload_json);
        $this->assertNull($run->triggered_by);
        $this->assertSame($agent->id, Lead::query()->sole()->assigned_agent_id);
        $this->assertSame(0, $foreign->refresh()->runs_count);
    }

    public function test_a_changed_lead_starts_workflows_once(): void
    {
        $lead = Lead::factory()->for($this->workspace)->create(['status' => 'new']);
        // This workflow changes the lead itself, which must not start it again.
        $this->workflow(TriggerType::LeadUpdated, [$this->node('note', 'update_lead', ['status' => 'contacted', 'note' => 'Changed: {{trigger.changed}}'])]);

        $this->patchJson("/api/leads/{$lead->id}", ['status' => 'new'])->assertOk();
        $this->assertDatabaseCount('workflow_runs', 0);

        $this->patchJson("/api/leads/{$lead->id}", ['status' => 'qualified'])->assertOk();
        $this->assertDatabaseCount('workflow_runs', 1);
        $this->assertSame('Changed: ["status"]', $lead->refresh()->notes);
        $this->assertSame('contacted', $lead->status->value);
    }

    public function test_a_question_without_an_answer_starts_workflows_when_it_is_handed_over(): void
    {
        $this->indexDocument($this->workspace, 'Refund Policy', 'Approved refunds are paid within 5 business days.');
        $this->workflow(TriggerType::ConversationEscalated, []);

        $this->postJson('/api/ai/ask', ['question' => 'When are approved refunds paid?'])->assertJsonPath('grounded', true);
        $this->assertDatabaseCount('workflow_runs', 0);

        $conversation = $this->postJson('/api/ai/ask', ['question' => 'Do you sell helicopters?'])->assertJsonPath('grounded', false)->json('conversation_id');
        // The conversation is already with a person.
        $this->postJson('/api/ai/ask', ['question' => 'And submarines?', 'conversation_id' => $conversation])->assertOk();

        $this->assertEquals(
            ['conversation_id' => $conversation, 'question' => 'Do you sell helicopters?', 'asked_by' => $this->admin->name],
            WorkflowRun::query()->sole()->trigger_payload_json,
        );
    }

    public function test_a_website_form_becomes_a_lead_through_the_webhook(): void
    {
        $config = ['name' => '{{trigger.name}}', 'email' => '{{trigger.email}}', 'company' => '{{trigger.company}}', 'message' => '{{trigger.message}}', 'source' => 'website'];
        $graph = $this->graph([$this->node('create', 'create_lead', $config), $this->node('note', 'update_lead', ['note' => 'Score {{lead.score}}'])]);
        $workflow = $this->postJson('/api/workflows', ['name' => 'Website form', 'trigger_type' => 'webhook', ...$graph])->assertCreated();
        $hook = '/api/hooks/'.$workflow->json('data.webhook_token');
        $form = ['name' => 'Ada Brooks', 'email' => 'Ada@Brooks.example', 'company' => 'Brooks Paper', 'message' => 'What are your rates?'];

        $this->withoutToken()->postJson($hook, $form)->assertAccepted()->assertExactJson(['status' => 'accepted']);
        // The same person writes again, now through a plain HTML form.
        $this->post($hook, ['email' => 'ada@brooks.example', 'message' => 'We are ready to sign the contract this month.'])->assertAccepted();

        $lead = Lead::query()->sole();
        $this->assertSame([$this->workspace->id, 'Ada Brooks', 'ada@brooks.example', 'purchase', 'website'], [$lead->workspace_id, $lead->name, $lead->email, $lead->intent->value, $lead->source]);
        $this->assertStringEndsWith("Score {$lead->score}", $lead->notes);
        $this->assertSame([true, false], WorkflowRun::query()->orderBy('id')->get()->map(fn (WorkflowRun $run): bool => $run->execution_trace_json[1]['output']['is_new'])->all());

        $this->postJson($hook, ['name' => 'Nobody', 'email' => 'not an address'])->assertAccepted();
        $this->assertSame('The lead needs a valid email address.', WorkflowRun::query()->latest('id')->first()->execution_trace_json[1]['error']);
    }

    public function test_webhook_addresses_are_secret_and_can_be_replaced(): void
    {
        $workflow = $this->postJson('/api/workflows', ['name' => 'Hook', 'trigger_type' => 'manual', ...$this->graph([])])->assertCreated()->assertJsonPath('data.webhook_token', null);
        $id = $workflow->json('data.id');
        $this->postJson("/api/workflows/{$id}/webhook")->assertConflict();

        $old = $this->putJson("/api/workflows/{$id}", ['trigger_type' => 'webhook'])->assertOk()->json('data.webhook_token');
        $this->assertSame($old, $this->putJson("/api/workflows/{$id}", ['name' => 'Renamed'])->json('data.webhook_token'));
        $new = $this->postJson("/api/workflows/{$id}/webhook")->assertOk()->json('data.webhook_token');
        $this->assertNotSame($old, $new);

        $this->postJson("/api/hooks/{$old}")->assertNotFound();
        $this->postJson("/api/hooks/{$new}")->assertAccepted();
        $this->postJson("/api/hooks/{$new}", ['text' => str_repeat('a', 40_000)])->assertJsonValidationErrors('payload');
        $this->postJson("/api/hooks/{$new}", [], ['X-NexusFlow-Workflow' => 'http-request'])->assertStatus(508);

        $this->putJson("/api/workflows/{$id}", ['is_active' => false])->assertOk();
        $this->postJson("/api/hooks/{$new}")->assertConflict();
        $this->putJson("/api/workflows/{$id}", ['is_active' => true, 'trigger_type' => 'manual'])->assertOk();
        $this->postJson("/api/hooks/{$new}")->assertNotFound();
        $this->putJson("/api/workflows/{$id}", ['trigger_type' => 'webhook'])->assertOk();
        $this->workspace->update(['status' => 'suspended']);
        $this->postJson("/api/hooks/{$new}")->assertNotFound();
        $this->assertDatabaseCount('workflow_runs', 1);

        $this->workspace->update(['status' => 'active']);
        $this->signIn($this->member($this->workspace, UserRole::Agent))->getJson('/api/workflows')->assertOk()->assertJsonMissingPath('data.0.webhook_token');
        $this->postJson("/api/workflows/{$id}/webhook")->assertForbidden();
    }

    public function test_outgoing_requests_are_marked_so_workflows_cannot_call_each_other_forever(): void
    {
        $this->app->instance(OutboundUrlGuard::class, new class extends OutboundUrlGuard
        {
            protected function resolve(string $host): array
            {
                return ['93.184.216.34'];
            }
        });
        Http::fake();
        $workflow = $this->workflow(TriggerType::Manual, [$this->node('call', 'http_request', ['url' => 'https://hooks.example.com/'])]);

        $this->postJson("/api/workflows/{$workflow->id}/execute")->assertJsonPath('data.status', 'completed');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-NexusFlow-Workflow'));
    }

    public function test_runs_are_listed_with_the_person_who_started_them(): void
    {
        $workflow = $this->workflow(TriggerType::LeadCreated, []);
        $this->postJson("/api/workflows/{$workflow->id}/execute", ['payload' => ['lead_id' => Lead::factory()->for($this->workspace)->create()->id]])
            ->assertJsonPath('data.started_by', $this->admin->name);
        $this->travel(1)->minutes();
        $this->postJson('/api/leads', ['name' => 'Ada Brooks', 'email' => 'ada@brooks.example', 'company' => 'Brooks Paper'])->assertCreated();

        $this->signIn($this->member($this->workspace, UserRole::Viewer))
            ->getJson("/api/workflows/{$workflow->id}/runs")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.started_by', null)
            ->assertJsonPath('data.1.started_by', $this->admin->name)
            ->assertJsonPath('data.0.execution_trace.0.status', 'completed');
        $this->getJson("/api/workflows/{$workflow->id}/runs?per_page=1")->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);

        $this->signIn($this->member(Workspace::factory()->create()))->getJson("/api/workflows/{$workflow->id}/runs")->assertNotFound();
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  array<string, mixed>  $attributes
     */
    private function workflow(TriggerType $trigger, array $steps, array $attributes = []): Workflow
    {
        $graph = $this->graph($steps);

        return Workflow::factory()->for($this->workspace)->graph($graph['nodes'], $graph['edges'])->create(['trigger_type' => $trigger, ...$attributes]);
    }

    /**
     * A chain of steps after a trigger.
     *
     * @param  list<array<string, mixed>>  $steps
     * @return array{nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}
     */
    private function graph(array $steps): array
    {
        $nodes = [$this->node('start', 'trigger'), ...$steps];
        $edges = [];

        foreach ($steps as $index => $step) {
            $edges[] = ['id' => "edge-{$index}", 'source' => $nodes[$index]['id'], 'target' => $step['id']];
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function node(string $id, string $type, array $config = []): array
    {
        return ['id' => $id, 'type' => $type, 'position' => ['x' => 0, 'y' => 0], 'data' => ['label' => $id, 'config' => $config]];
    }
}
