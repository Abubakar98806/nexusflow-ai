<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        User::factory()->for($this->workspace)->role(UserRole::Viewer)->create(['name' => 'Zoe Park']);
        User::factory()->for($this->workspace)->role(UserRole::Agent)->create(['name' => 'Amir Khan', 'job_title' => 'Support Agent']);
    }

    public function test_the_team_lists_the_workspace_by_name(): void
    {
        $this->member(Workspace::factory()->create());
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->signIn(User::query()->where('name', 'Amir Khan')->sole())
            ->getJson('/api/team')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Amir Khan', 'Zoe Park'])
            ->assertJsonPath('data.0.role', 'agent')
            ->assertJsonPath('data.0.job_title', 'Support Agent');

        $this->assertSame(['id', 'name', 'email', 'role', 'job_title'], array_keys($response->json('data.0')));

        $this->signIn($superAdmin);
        $this->getJson('/api/team')->assertUnprocessable();
        $this->getJson('/api/team', ['X-Workspace-Slug' => $this->workspace->slug])->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_listed_agents_and_admins_can_be_given_a_lead(): void
    {
        $lead = Lead::factory()->for($this->workspace)->create();
        $this->signIn($this->member($this->workspace));

        foreach ($this->getJson('/api/team')->json('data') as $member) {
            $response = $this->patchJson("/api/leads/{$lead->id}", ['assigned_agent_id' => $member['id']]);

            $member['role'] === 'viewer'
                ? $response->assertJsonValidationErrors('assigned_agent_id')
                : $response->assertOk()->assertJsonPath('data.assigned_agent.id', $member['id']);
        }
    }
}
