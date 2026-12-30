<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        $this->agent = $this->member($this->workspace, UserRole::Agent);
        $this->indexDocument($this->workspace, 'Refund Policy', 'Approved refunds are paid within 5 business days to the original card.');
        $this->signIn($this->agent);
    }

    public function test_a_conversation_reads_back_as_it_was_answered(): void
    {
        $first = $this->ask('When are approved refunds paid?');
        $second = $this->ask('Who won the football championship?', $first['conversation_id']);

        $response = $this->getJson("/api/ai/conversations/{$first['conversation_id']}")
            ->assertOk()
            ->assertJsonPath('data.title', 'When are approved refunds paid?')
            ->assertJsonPath('data.status', 'escalated')
            ->assertJsonCount(4, 'data.messages')
            ->assertJsonPath('data.messages.0.role', 'user')
            ->assertJsonPath('data.messages.0.content', 'When are approved refunds paid?')
            ->assertJsonPath('data.messages.0.grounded', null)
            ->assertJsonPath('data.messages.0.citations', [])
            ->assertJsonPath('data.messages.2.content', 'Who won the football championship?');

        foreach ([1 => $first, 3 => $second] as $position => $answer) {
            $message = $response->json("data.messages.{$position}");

            $this->assertSame('assistant', $message['role']);
            $this->assertSame($answer['message_id'], $message['id']);
            $this->assertSame($answer['answer'], $message['content']);

            foreach (['grounded', 'citations', 'confidence_score', 'latency_ms', 'provider', 'model', 'usage'] as $field) {
                // Equal, not identical: MySQL and TiDB store JSON objects with their keys reordered.
                $this->assertEquals($answer[$field], $message[$field], $field);
            }
        }

        $this->assertTrue($response->json('data.messages.1.grounded'));
        $this->assertFalse($response->json('data.messages.3.grounded'));
    }

    public function test_conversations_are_listed_by_latest_activity(): void
    {
        $older = $this->ask('When are approved refunds paid?')['conversation_id'];
        $this->travel(5)->minutes();
        $newer = $this->ask('Which card receives the refund?')['conversation_id'];

        $this->getJson('/api/ai/conversations')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$newer, $older])
            ->assertJsonPath('meta.total', 2)
            ->assertJsonMissingPath('data.0.messages');

        $this->travel(5)->minutes();
        $this->ask('When are refunds paid?', $older);

        $this->getJson('/api/ai/conversations')->assertJsonPath('data.*.id', [$older, $newer]);
        $this->getJson('/api/ai/conversations?per_page=1&page=2')->assertJsonPath('data.*.id', [$newer]);
        $this->getJson('/api/ai/conversations?per_page=500')->assertJsonValidationErrors('per_page');
    }

    public function test_people_read_only_their_own_conversations(): void
    {
        $id = $this->ask('When are approved refunds paid?')['conversation_id'];

        // Not even an admin of the same workspace.
        $this->signIn($this->member($this->workspace, UserRole::Admin));

        $this->getJson('/api/ai/conversations')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/ai/conversations/{$id}")->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_a_super_admins_conversations_stay_with_their_workspace(): void
    {
        $other = Workspace::factory()->create();
        $this->signIn(User::factory()->superAdmin()->create());

        $id = $this->postJson('/api/ai/ask', ['question' => 'When are refunds paid?'], ['X-Workspace-Slug' => $this->workspace->slug])
            ->assertOk()
            ->json('conversation_id');

        $this->getJson('/api/ai/conversations', ['X-Workspace-Slug' => $this->workspace->slug])->assertJsonPath('data.*.id', [$id]);
        $this->getJson('/api/ai/conversations', ['X-Workspace-Slug' => $other->slug])->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/ai/conversations/{$id}", ['X-Workspace-Slug' => $other->slug])->assertNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function ask(string $question, ?int $conversationId = null): array
    {
        return $this->postJson('/api/ai/ask', ['question' => $question, 'conversation_id' => $conversationId])->assertOk()->json();
    }
}
