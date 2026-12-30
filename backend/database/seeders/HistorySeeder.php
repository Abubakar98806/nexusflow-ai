<?php

namespace Database\Seeders;

use App\Enums\ConversationStatus;
use App\Enums\MessageRole;
use App\Enums\RunStatus;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Services\Ai\Answer;
use App\Services\Ai\AnswerEngine;
use App\Services\Workflows\WorkflowEngine;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Thirty days of conversations and workflow runs for the active workspace.
 *
 * Answers and traces come from the real engines: each question and payload is
 * processed once, and the result is reused for the days it appears on. Rows are
 * inserted in bulk, because a hosted database may be far from the container.
 */
class HistorySeeder
{
    private const DAYS = 30;

    private const INSERT_BATCH = 50;

    private Randomizer $random;

    public function __construct(
        private AnswerEngine $answers,
        private WorkflowEngine $workflows,
    ) {
        // A fixed seed gives every installation the same history.
        $this->random = new Randomizer(new Mt19937(20_260_101));
    }

    /**
     * @param  list<User>  $agents
     */
    public function seed(WorkspaceBlueprint $blueprint, array $agents): void
    {
        $settings = ['nexusflow.ai.provider' => config('nexusflow.ai.provider'), 'mail.default' => config('mail.default')];

        // No paid model calls and no outgoing mail while building the history.
        config(['nexusflow.ai.provider' => 'local', 'mail.default' => 'array']);

        try {
            $this->seedConversations($blueprint->questions(), $agents);
            $this->seedRuns($blueprint->runPayloads(), $agents);
        } finally {
            config($settings);
        }
    }

    /**
     * @param  list<string>  $questions
     * @param  list<User>  $agents
     */
    private function seedConversations(array $questions, array $agents): void
    {
        $workspaceId = $agents[0]->workspace_id;
        $answers = [];

        foreach ($questions as $question) {
            $answers[$question] = $this->answers->answer($question);
        }

        $rows = array_map(function (CarbonInterface $time) use ($questions, $answers, $agents, $workspaceId): array {
            $question = $questions[$this->random->getInt(0, count($questions) - 1)];

            return [
                'workspace_id' => $workspaceId,
                'user_id' => $agents[$this->random->getInt(0, count($agents) - 1)]->getKey(),
                'title' => Str::limit($question, 150),
                'status' => ($answers[$question]->grounded ? ConversationStatus::Resolved : ConversationStatus::Escalated)->value,
                'created_at' => $time->toDateTimeString(),
                'updated_at' => $time->toDateTimeString(),
            ];
        }, $this->moments(2, 5));

        foreach (array_chunk($rows, self::INSERT_BATCH) as $batch) {
            AiConversation::query()->insert($batch);
        }

        $messages = AiConversation::query()->get()
            ->flatMap(fn (AiConversation $conversation): array => $this->messages($conversation, $answers[$conversation->title]));

        foreach ($messages->chunk(self::INSERT_BATCH) as $batch) {
            AiMessage::query()->insert($batch->values()->all());
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function messages(AiConversation $conversation, Answer $answer): array
    {
        $latency = $answer->latencyMs + $this->random->getInt(35, 160);
        $base = [
            'workspace_id' => $conversation->workspace_id,
            'conversation_id' => $conversation->getKey(),
            'citations_json' => null,
            'confidence_score' => null,
            'latency_ms' => null,
            'provider' => null,
            'model' => null,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
        ];

        return [
            [
                ...$base,
                'role' => MessageRole::User->value,
                'content' => $conversation->title,
                'created_at' => $conversation->created_at->format('Y-m-d H:i:s.u'),
            ],
            [
                ...$base,
                'role' => MessageRole::Assistant->value,
                'content' => $answer->text,
                'citations_json' => json_encode($answer->citations, JSON_THROW_ON_ERROR),
                'confidence_score' => $answer->confidence,
                'latency_ms' => $latency,
                'provider' => $answer->provider,
                'model' => $answer->model,
                'prompt_tokens' => $answer->promptTokens,
                'completion_tokens' => $answer->completionTokens,
                'created_at' => $conversation->created_at->copy()->addMilliseconds($latency)->format('Y-m-d H:i:s.u'),
            ],
        ];
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $payloads
     * @param  list<User>  $agents
     */
    private function seedRuns(array $payloads, array $agents): void
    {
        foreach (Workflow::query()->orderBy('id')->get() as $workflow) {
            $results = array_map(fn (array $payload): WorkflowRun => $this->rehearse($workflow, $payload), $payloads[$workflow->name]);
            $moments = $this->moments(0, 3);
            $rows = [];

            foreach ($moments as $time) {
                // Failures are the last payload and stay rare.
                $isFailure = $this->random->getInt(1, 100) <= 5 && end($results)->status === RunStatus::Failed;
                $successes = array_values(array_filter($results, fn (WorkflowRun $run): bool => $run->status === RunStatus::Completed));
                $result = $isFailure ? end($results) : $successes[$this->random->getInt(0, count($successes) - 1)];

                $rows[] = [
                    'workspace_id' => $workflow->workspace_id,
                    'workflow_id' => $workflow->getKey(),
                    'triggered_by' => $agents[$this->random->getInt(0, count($agents) - 1)]->getKey(),
                    'status' => $result->status->value,
                    'trigger_payload_json' => json_encode((object) $result->trigger_payload_json, JSON_THROW_ON_ERROR),
                    'execution_trace_json' => json_encode($this->shift($result->execution_trace_json, $time), JSON_THROW_ON_ERROR),
                    'duration_ms' => $result->duration_ms,
                    'created_at' => $time->toDateTimeString(),
                    'updated_at' => $time->toDateTimeString(),
                ];
            }

            foreach (array_chunk($rows, self::INSERT_BATCH) as $batch) {
                WorkflowRun::query()->insert($batch);
            }

            $workflow->forceFill(['runs_count' => count($rows), 'last_run_at' => end($moments)])->save();
        }
    }

    /**
     * Runs the workflow for its trace and undoes every change it made.
     *
     * @param  array<string, mixed>  $payload
     */
    private function rehearse(Workflow $workflow, array $payload): WorkflowRun
    {
        DB::beginTransaction();

        try {
            return $this->workflows->run($workflow, $payload);
        } finally {
            DB::rollBack();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $trace
     * @return list<array<string, mixed>>
     */
    private function shift(array $trace, CarbonInterface $startedAt): array
    {
        $clock = $startedAt->copy();

        return array_map(function (array $step) use ($clock): array {
            if (isset($step['started_at'])) {
                $step['started_at'] = $clock->toIso8601ZuluString('millisecond');
                $clock->addMicroseconds((int) ($step['duration_ms'] * 1000));
            }

            return $step;
        }, $trace);
    }

    /**
     * Times during the working day, oldest first, with quieter weekends.
     *
     * @return list<CarbonInterface>
     */
    private function moments(int $minimum, int $maximum): array
    {
        $moments = [];

        for ($day = self::DAYS - 1; $day >= 0; $day--) {
            $date = now()->subDays($day)->startOfDay();
            $count = $date->isWeekend() ? $this->random->getInt(0, 1) : $this->random->getInt($minimum, $maximum);

            for ($i = 0; $i < $count; $i++) {
                $moments[] = $date->copy()->addSeconds($this->random->getInt(8 * 3600, 18 * 3600));
            }
        }

        $moments = array_filter($moments, fn (CarbonInterface $moment): bool => $moment->isPast());
        sort($moments);

        return $moments;
    }
}
