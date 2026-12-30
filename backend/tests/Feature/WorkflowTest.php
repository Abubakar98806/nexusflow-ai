<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workflow;
use App\Models\Workspace;
use App\Services\Workflows\OutboundUrlGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WorkflowTest extends TestCase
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

    public function test_a_workflow_is_created_listed_and_updated(): void
    {
        $graph = $this->branchingGraph();

        $created = $this->postJson('/api/workflows', ['name' => 'Lead routing', 'trigger_type' => 'lead_created', ...$graph])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.runs_count', 0);
        $id = $created->json('data.id');

        $updated = $this->putJson("/api/workflows/{$id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Equal, not identical: MySQL and TiDB store JSON objects with their keys reordered.
        foreach ([$created, $updated] as $response) {
            $this->assertEquals($graph['nodes'], $response->json('data.nodes'));
            $this->assertEquals($graph['edges'], $response->json('data.edges'));
        }

        $this->postJson("/api/workflows/{$id}/execute")->assertConflict();

        $this->getJson('/api/workflows')->assertOk()->assertJsonPath('data.0.name', 'Lead routing')->assertJsonPath('data.0.last_run', null);
        $this->assertDatabaseHas('audit_logs', ['event' => 'workflow.updated', 'actor_id' => $this->admin->id]);
    }

    public function test_graphs_that_cannot_run_are_rejected(): void
    {
        $trigger = $this->node('start', 'trigger');
        $note = $this->node('note', 'update_lead', ['note' => 'Hello']);
        $other = $this->node('other', 'update_lead', ['note' => 'Hello']);
        $condition = $this->node('check', 'condition', ['field' => '{{lead.score}}', 'operator' => 'equals', 'value' => 1]);

        $cases = [
            'nodes' => [[$note], []],
            'nodes.1.type' => [[$trigger, $this->node('x', 'shell_command')], []],
            'nodes.1.id' => [[$trigger, $this->node('start', 'update_lead', ['note' => 'Hello'])], []],
            'nodes.1.data.config.operator' => [[$trigger, $this->node('check', 'condition', ['field' => 'a', 'operator' => 'like'])], []],
            'edges.0' => [[$trigger], [$this->edge('start', 'missing')]],
            'edges.0.sourceHandle' => [[$trigger, $condition, $note], [$this->edge('check', 'note')]],
            'edges' => [[$trigger, $note, $other], [$this->edge('start', 'note'), $this->edge('note', 'other'), $this->edge('other', 'note')]],
        ];

        foreach ($cases as $field => [$nodes, $edges]) {
            $this->postJson('/api/workflows', ['name' => 'Broken', 'trigger_type' => 'manual', 'nodes' => $nodes, 'edges' => $edges])
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseCount('workflows', 0);
    }

    public function test_execution_follows_the_matching_branch_and_records_every_step(): void
    {
        Mail::fake();
        $busy = $this->member($this->workspace, UserRole::Agent);
        $free = $this->member($this->workspace, UserRole::Agent);
        Lead::factory()->for($this->workspace)->for($busy, 'assignedAgent')->create();
        $lead = Lead::factory()->for($this->workspace)->create(['score' => 88, 'message' => 'We are ready to sign the contract.']);
        $workflow = Workflow::factory()->for($this->workspace)->graph(...$this->branchingGraph())->create();

        $run = $this->postJson("/api/workflows/{$workflow->id}/execute", ['payload' => ['lead_id' => $lead->id]])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.trigger_payload.lead_id', $lead->id);

        $trace = collect($run->json('data.execution_trace'))->keyBy('node_id');
        $this->assertSame(['start', 'read', 'check', 'assign', 'later', 'done'], $trace->sortBy('step')->keys()->all());
        $this->assertSame('purchase', $trace['read']['output']['intent']);
        $this->assertSame('true', $trace['check']['branch']);
        $this->assertSame($free->id, $trace['assign']['output']['agent_id']);
        $this->assertSame('skipped', $trace['later']['status']);
        $this->assertSame('completed', $trace['done']['status']);
        $this->assertArrayHasKey('duration_ms', $trace['done']);

        $lead->refresh();
        $this->assertSame($free->id, $lead->assigned_agent_id);
        $this->assertSame('qualified', $lead->status->value);
        $this->assertSame('Intent purchase, score 88', $lead->notes);

        $this->getJson('/api/workflows')
            ->assertJsonPath('data.0.runs_count', 1)
            ->assertJsonPath('data.0.last_run.id', $run->json('data.id'));
    }

    public function test_a_failing_step_stops_the_run_and_explains_why(): void
    {
        $foreignLead = Lead::factory()->create();
        $workflow = Workflow::factory()->for($this->workspace)->graph(...$this->branchingGraph())->create();

        $this->postJson("/api/workflows/{$workflow->id}/execute", ['payload' => ['lead_id' => $foreignLead->id]])
            ->assertOk()
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.execution_trace.0.error', 'The lead in the trigger payload does not exist in this workspace.')
            ->assertJsonPath('data.execution_trace.1.status', 'skipped')
            ->assertJsonPath('data.execution_trace.1.reason', 'An earlier step failed.');

        $this->assertDatabaseHas('workflow_runs', ['workflow_id' => $workflow->id, 'status' => 'failed', 'triggered_by' => $this->admin->id]);
    }

    public function test_the_knowledge_step_uses_the_workspace_documents(): void
    {
        $this->indexDocument($this->workspace, 'Refund Policy', 'Approved refunds are paid within 5 business days.');

        $this->execute([$this->node('answer', 'ai_answer', ['question' => '{{trigger.question}}'])], ['question' => 'When are approved refunds paid?'])
            ->assertJsonPath('data.execution_trace.1.output.grounded', true)
            ->assertJsonPath('data.execution_trace.1.output.citations.0.document_title', 'Refund Policy');
    }

    public function test_notifications_reach_workspace_members_only(): void
    {
        config(['mail.default' => 'array']);
        $outsider = $this->member(Workspace::factory()->create());
        $config = ['subject' => "Hello {{trigger.name}}\r\nBcc: someone@example.com", 'message' => 'Body'];

        $this->execute([$this->node('mail', 'notify_team', ['recipients' => 'admins', ...$config])], ['name' => 'Ana'])
            ->assertJsonPath('data.execution_trace.1.output.recipients', [$this->admin->email])
            ->assertJsonPath('data.execution_trace.1.output.subject', 'Hello Ana Bcc: someone@example.com');
        $this->execute([$this->node('mail', 'notify_team', ['recipients' => $outsider->email, ...$config])])
            ->assertJsonPath('data.status', 'failed');

        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_http_steps_call_public_https_hosts(): void
    {
        $this->resolveHostsTo('93.184.216.34');
        Http::fake(['hooks.example.com/*' => Http::response(['ok' => true])]);

        $this->execute(
            [$this->node('call', 'http_request', ['url' => 'https://hooks.example.com/leads', 'body' => ['company' => '{{trigger.company}}']])],
            ['company' => 'Acme'],
        )->assertJsonPath('data.execution_trace.1.output', ['status_code' => 200, 'response' => ['ok' => true]]);

        Http::assertSent(fn (Request $request): bool => $request->data() === ['company' => 'Acme']);
    }

    public function test_http_steps_cannot_reach_internal_addresses(): void
    {
        Http::fake();

        foreach (['127.0.0.1', '10.0.0.5', '169.254.169.254', '192.168.1.1', '0.0.0.0'] as $address) {
            $this->resolveHostsTo($address);
            $this->execute([$this->node('call', 'http_request', ['url' => 'https://internal.example.com/'])])
                ->assertJsonPath('data.status', 'failed')
                ->assertJsonPath('data.execution_trace.1.error', 'Requests to private or internal addresses are not allowed.');
        }

        $this->execute([$this->node('call', 'http_request', ['url' => 'https://user@example.com:8443/'])])->assertJsonPath('data.status', 'failed');
        Http::assertNothingSent();
    }

    public function test_an_oversized_payload_is_rejected(): void
    {
        $workflow = Workflow::factory()->for($this->workspace)->create();

        $this->postJson("/api/workflows/{$workflow->id}/execute", ['payload' => ['text' => str_repeat('a', 40_000)]])
            ->assertJsonValidationErrors('payload');
        $this->postJson("/api/workflows/{$workflow->id}/execute")->assertOk()->assertJsonPath('data.status', 'completed');
    }

    /**
     * Runs a chain of steps after a trigger.
     *
     * @param  list<array<string, mixed>>  $steps
     * @param  array<string, mixed>  $payload
     */
    private function execute(array $steps, array $payload = [])
    {
        $nodes = [$this->node('start', 'trigger'), ...$steps];
        $edges = [];

        foreach ($steps as $index => $step) {
            $edges[] = $this->edge($nodes[$index]['id'], $step['id']);
        }

        $workflow = Workflow::factory()->for($this->workspace)->graph($nodes, $edges)->create();

        return $this->postJson("/api/workflows/{$workflow->id}/execute", ['payload' => $payload])->assertOk();
    }

    /**
     * @return array{nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}
     */
    private function branchingGraph(): array
    {
        return [
            'nodes' => [
                $this->node('start', 'trigger', ['required_fields' => ['lead_id']]),
                $this->node('read', 'ai_classify', ['text' => '{{lead.message}}']),
                $this->node('check', 'condition', ['field' => '{{lead.score}}', 'operator' => 'greater_or_equal', 'value' => 70]),
                $this->node('assign', 'assign_lead', ['agent_email' => null]),
                $this->node('later', 'update_lead', ['note' => 'Follow up later']),
                $this->node('done', 'update_lead', ['status' => 'qualified', 'note' => 'Intent {{nodes.read.intent}}, score {{lead.score}}']),
            ],
            'edges' => [
                $this->edge('start', 'read'),
                $this->edge('read', 'check'),
                $this->edge('check', 'assign', 'true'),
                $this->edge('check', 'later', 'false'),
                $this->edge('assign', 'done'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function node(string $id, string $type, array $config = []): array
    {
        return ['id' => $id, 'type' => $type, 'position' => ['x' => 0, 'y' => 0], 'data' => ['label' => $id, 'config' => $config]];
    }

    /**
     * @return array<string, mixed>
     */
    private function edge(string $source, string $target, ?string $handle = null): array
    {
        return ['id' => "{$source}-{$target}", 'source' => $source, 'target' => $target, 'sourceHandle' => $handle];
    }

    private function resolveHostsTo(string $address): void
    {
        $this->app->instance(OutboundUrlGuard::class, new class($address) extends OutboundUrlGuard
        {
            public function __construct(private string $address) {}

            protected function resolve(string $host): array
            {
                return [$this->address];
            }
        });
    }
}
