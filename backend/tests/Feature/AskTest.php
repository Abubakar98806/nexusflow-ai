<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AskTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = Workspace::factory()->create();
        $this->user = $this->member($this->workspace);
        $this->indexDocument($this->workspace, 'Refund Policy', <<<'MARKDOWN'
            # Refund Policy

            ## Refund window

            Refunds are available within 30 days of purchase. Gift cards are final sale.

            ## Payment

            Approved refunds are paid within 5 business days to the original card.
            MARKDOWN);
        $this->indexDocument($this->workspace, 'Support Hours', "# Support Hours\n\nThe support desk is open from 08:00 to 18:00 on weekdays.");
        $this->signIn($this->user);
    }

    public function test_the_built_in_engine_answers_with_exact_citations(): void
    {
        $response = $this->postJson('/api/ai/ask', ['question' => 'How quickly are approved refunds paid?'])
            ->assertOk()
            ->assertJsonPath('grounded', true)
            ->assertJsonPath('provider', 'local')
            ->assertJsonPath('conversation_status', 'resolved')
            ->assertJsonPath('citations.0.document_title', 'Refund Policy')
            ->assertJsonPath('citations.0.chunk_index', 1)
            ->assertJsonPath('citations.0.snippet', 'Approved refunds are paid within 5 business days to the original card.');

        $this->assertSame(
            ['document_id', 'document_title', 'chunk_index', 'snippet', 'relevance_score'],
            array_keys($response->json('citations.0')),
        );
        $this->assertStringContainsString('within 5 business days to the original card. [1]', $response->json('answer'));

        $message = AiMessage::query()->findOrFail($response->json('message_id'));
        // Equal, not identical: MySQL and TiDB store JSON objects with their keys reordered.
        $this->assertEquals($response->json('citations'), $message->citations_json);
        $this->assertGreaterThan(0, $message->latency_ms);
        $this->assertGreaterThan(0.45, $message->confidence_score);
    }

    public function test_an_uncovered_question_is_escalated_instead_of_guessed(): void
    {
        $this->postJson('/api/ai/ask', ['question' => 'Who won the football championship?'])
            ->assertOk()
            ->assertJsonPath('grounded', false)
            ->assertJsonPath('conversation_status', 'escalated')
            ->assertJsonPath('citations', []);
    }

    public function test_a_question_is_found_among_other_sentences(): void
    {
        $this->postJson('/api/ai/ask', ['question' => 'Hello, my sister bought a green lamp for our new kitchen in Oslo last week. How quickly are approved refunds paid?'])
            ->assertOk()
            ->assertJsonPath('grounded', true)
            ->assertJsonPath('citations.0.snippet', 'Approved refunds are paid within 5 business days to the original card.');

        // On its own, the question says too little to look for an answer.
        $this->postJson('/api/ai/ask', ['question' => 'My sister bought a green lamp for our new kitchen in Oslo last week. When is it paid?'])
            ->assertOk()
            ->assertJsonPath('grounded', false);
    }

    public function test_a_conversation_keeps_its_messages_in_order_and_belongs_to_one_person(): void
    {
        $id = $this->postJson('/api/ai/ask', ['question' => 'How quickly are approved refunds paid?'])->json('conversation_id');
        $this->postJson('/api/ai/ask', ['question' => 'When is the support desk open?', 'conversation_id' => $id])
            ->assertOk()
            ->assertJsonPath('conversation_id', $id);

        $roles = AiConversation::query()->findOrFail($id)->messages()->orderBy('created_at')->get()->map(fn (AiMessage $message) => $message->role->value);
        $this->assertSame(['user', 'assistant', 'user', 'assistant'], $roles->all());

        $this->signIn($this->member($this->workspace))
            ->postJson('/api/ai/ask', ['question' => 'When is the support desk open?', 'conversation_id' => $id])
            ->assertNotFound();
    }

    public function test_openai_answers_when_its_key_is_set(): void
    {
        config(['nexusflow.ai.openai.key' => 'secret-key']);
        Http::fake(['api.openai.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'They are paid within 5 business days [2][9]. Buyers have 30 days [1, 2].']]],
            'usage' => ['prompt_tokens' => 210, 'completion_tokens' => 24],
        ])]);

        $response = $this->postJson('/api/ai/ask', ['question' => 'When are refunds available and when are they paid?'])
            ->assertOk()
            ->assertJsonPath('provider', 'openai')
            ->assertJsonPath('usage.total_tokens', 234)
            // Renumbered to the order of the citations; the unknown source is gone.
            ->assertJsonPath('answer', 'They are paid within 5 business days [1]. Buyers have 30 days [2] [1].')
            ->assertJsonCount(2, 'citations');

        $this->assertNotSame($response->json('citations.0.chunk_index'), $response->json('citations.1.chunk_index'));
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer secret-key')
            && str_contains($request['messages'][1]['content'], 'Approved refunds are paid within 5 business days'));
    }

    public function test_gemini_answers_when_only_its_key_is_set(): void
    {
        config(['nexusflow.ai.gemini.key' => 'secret-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'NO_ANSWER']]]]],
            'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 3],
        ])]);

        $this->postJson('/api/ai/ask', ['question' => 'Are refunds paid in gold?'])
            ->assertOk()
            ->assertJsonPath('provider', 'gemini')
            ->assertJsonPath('grounded', false)
            ->assertJsonPath('citations', []);
    }

    public function test_a_failing_provider_falls_back_to_the_built_in_engine(): void
    {
        config(['nexusflow.ai.openai.key' => 'secret-key']);
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429)]);

        $this->postJson('/api/ai/ask', ['question' => 'How quickly are approved refunds paid?'])
            ->assertOk()
            ->assertJsonPath('provider', 'local')
            ->assertJsonPath('grounded', true)
            ->assertDontSee('Quota');
    }

    public function test_questions_with_special_characters_are_safe(): void
    {
        foreach (['"; drop table leads; --', '$."a" [0] -> \'x\' \\', '???', 'Rückerstattung für 1,200.50 €?', '日本語の質問'] as $question) {
            $this->postJson('/api/ai/ask', ['question' => $question])->assertOk()->assertJsonPath('grounded', false);
        }

        $this->postJson('/api/ai/ask', ['question' => ''])->assertJsonValidationErrors('question');
    }
}
