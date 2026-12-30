<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        $this->signIn($this->member($this->workspace, UserRole::Agent));
    }

    public function test_leads_are_sorted_by_score_and_filtered(): void
    {
        Lead::factory()->for($this->workspace)->create(['score' => 30, 'company' => 'Alder Works']);
        Lead::factory()->for($this->workspace)->create(['score' => 90, 'company' => 'Birch Group', 'status' => LeadStatus::Qualified]);

        $this->getJson('/api/leads')
            ->assertOk()
            ->assertJsonPath('data.0.score', 90)
            ->assertJsonStructure(['data' => [['id', 'score', 'sentiment', 'intent', 'assigned_agent', 'deal_value']], 'meta' => ['total']]);
        $this->getJson('/api/leads?search=alder')->assertJsonCount(1, 'data')->assertJsonPath('data.0.score', 30);
        $this->getJson('/api/leads?min_score=80&status=qualified')->assertJsonCount(1, 'data');
        $this->getJson('/api/leads?sort=score&direction=asc')->assertJsonPath('data.0.score', 30);
        $this->getJson('/api/leads?sort=password')->assertJsonValidationErrors('sort');
    }

    public function test_a_new_message_rescores_the_lead(): void
    {
        $lead = Lead::factory()->for($this->workspace)->create();

        $score = $this->patchJson("/api/leads/{$lead->id}", ['message' => 'We are ready to sign the contract this month.', 'deal_value' => 125000.5])
            ->assertOk()
            ->assertJsonPath('data.intent', 'purchase')
            ->assertJsonPath('data.sentiment', 'positive')
            ->assertJsonPath('data.deal_value', 125000.5)
            ->json('data.score');

        $this->assertGreaterThan(70, $score);
        $this->assertSame($score, collect($lead->refresh()->score_factors_json)->sum('points'));

        $this->patchJson("/api/leads/{$lead->id}", ['message' => 'We are not happy and want to cancel.'])
            ->assertJsonPath('data.intent', 'cancellation')
            ->assertJsonPath('data.sentiment', 'negative');
        $this->assertDatabaseHas('audit_logs', ['event' => 'lead.updated', 'workspace_id' => $this->workspace->id]);
    }

    public function test_leads_are_assigned_to_agents_of_the_same_workspace_only(): void
    {
        $lead = Lead::factory()->for($this->workspace)->create();
        $agent = $this->member($this->workspace, UserRole::Agent);

        $this->patchJson("/api/leads/{$lead->id}", ['assigned_agent_id' => $agent->id])->assertJsonPath('data.assigned_agent.id', $agent->id);

        foreach ([$this->member(Workspace::factory()->create(), UserRole::Agent), $this->member($this->workspace, UserRole::Viewer)] as $ineligible) {
            $this->patchJson("/api/leads/{$lead->id}", ['assigned_agent_id' => $ineligible->id])->assertJsonValidationErrors('assigned_agent_id');
        }

        $this->patchJson("/api/leads/{$lead->id}", ['assigned_agent_id' => null])->assertJsonPath('data.assigned_agent', null);
    }

    public function test_the_score_cannot_be_set_directly(): void
    {
        $lead = Lead::factory()->for($this->workspace)->create(['score' => 50]);

        $this->patchJson("/api/leads/{$lead->id}", ['score' => 99, 'workspace_id' => 999, 'status' => 'contacted'])->assertOk();

        $this->assertSame(50, $lead->refresh()->score);
        $this->assertSame($this->workspace->id, $lead->workspace_id);
    }
}
