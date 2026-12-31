<?php

namespace Database\Seeders;

use App\Enums\ConversationStatus;
use App\Enums\MessageRole;
use App\Enums\RunStatus;
use App\Enums\TriggerType;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Lead;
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
 * Sixty days of conversations and workflow runs for the active workspace.
 *
 * Answers and traces come from the real engines: each question and payload is
 * processed once, and the result is reused for the days it appears on. Rows are
 * inserted in bulk, because a hosted database may be far from the container.
 */
class HistorySeeder
{
    private const DAYS = 60;

    /** How busy the first day is compared with today. */
    private const START_LEVEL = 0.6;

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
     * @param  list<User>  $people
     */
    public function seed(WorkspaceBlueprint $blueprint, array $people): void
    {
        $settings = ['nexusflow.ai.provider' => config('nexusflow.ai.provider'), 'mail.default' => config('mail.default')];

        // No paid model calls and no outgoing mail while building the history.
        config(['nexusflow.ai.provider' => 'local', 'mail.default' => 'array']);

        try {
            $this->seedConversations($blueprint->questions(), $people);
            $this->seedRuns($blueprint->runPayloads(), $people);
        } finally {
            config($settings);
        }
    }

    /**
     * @param  list<string>  $questions
     * @param  list<User>  $people
     */
    private function seedConversations(array $questions, array $people): void
    {
        $workspaceId = $people[0]->workspace_id;
        $answers = [];

        foreach ($questions as $question) {
            $answers[$question] = $this->answers->answer($question);
        }

        $answered = array_values(array_filter($questions, fn (string $question): bool => $answers[$question]->grounded));
        $pools = ['answered' => $answered, 'unanswered' => array_values(array_diff($questions, $answered))];
        $decks = [];

        $rows = array_map(function (CarbonInterface $time) use ($pools, &$decks, $answers, $people, $workspaceId): array {
            // The documents grow, so fewer questions stay without an answer.
            $share = 16 - 9 * (1 - $time->diffInDays(now()) / self::DAYS);
            $pool = $this->random->getInt(1, 100) <= $share ? 'unanswered' : 'answered';
            $person = $people[$this->random->getInt(0, count($people) - 1)]->getKey();
            // Nobody asks the same question again before they went through all of them.
            if (empty($decks[$person][$pool])) {
                $decks[$person][$pool] = $this->random->shuffleArray($pools[$pool]);
            }
            $question = array_pop($decks[$person][$pool]);

            return [
                'workspace_id' => $workspaceId,
                'user_id' => $person,
                'title' => Str::limit($question, 150),
                'status' => ($answers[$question]->grounded ? ConversationStatus::Resolved : ConversationStatus::Escalated)->value,
                'created_at' => $time->toDateTimeString(),
                'updated_at' => $time->toDateTimeString(),
            ];
        }, $this->moments(9, 17));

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
     * @param  list<User>  $people
     */
    private function seedRuns(array $payloads, array $people): void
    {
        foreach (Workflow::query()->orderBy('id')->get() as $workflow) {
            $runs = match ($workflow->trigger_type) {
                TriggerType::LeadCreated => $this->runsForLeads($workflow),
                TriggerType::ConversationEscalated => $this->runsForEscalations($workflow),
                default => $this->runsForPayloads($workflow, $payloads[$workflow->name]),
            };

            $rows = array_map(fn (array $run): array => [
                'workspace_id' => $workflow->workspace_id,
                'workflow_id' => $workflow->getKey(),
                // Most runs started by themselves.
                'triggered_by' => $this->random->getInt(1, 100) <= 12 ? $people[$this->random->getInt(0, count($people) - 1)]->getKey() : null,
                'status' => $run['result']->status->value,
                'trigger_payload_json' => json_encode((object) $run['result']->trigger_payload_json, JSON_THROW_ON_ERROR),
                'execution_trace_json' => json_encode($this->shift($run['result']->execution_trace_json, $run['time']), JSON_THROW_ON_ERROR),
                'duration_ms' => $run['result']->duration_ms,
                'created_at' => $run['time']->toDateTimeString(),
                'updated_at' => $run['time']->toDateTimeString(),
            ], $runs);

            foreach (array_chunk($rows, self::INSERT_BATCH) as $batch) {
                WorkflowRun::query()->insert($batch);
            }

            $workflow->forceFill(['runs_count' => count($runs), 'last_run_at' => end($runs)['time'] ?? null])->save();
        }
    }

    /**
     * One run for every lead that arrived.
     *
     * @return list<array{time: CarbonInterface, result: WorkflowRun}>
     */
    private function runsForLeads(Workflow $workflow): array
    {
        return Lead::query()->oldest()->where('created_at', '>=', now()->subDays(self::DAYS))->get()
            ->map(fn (Lead $lead): array => [
                'time' => $lead->created_at,
                'result' => $this->rehearse($workflow, ['lead_id' => $lead->getKey()]),
            ])->all();
    }

    /**
     * One run for every question that went to a person.
     *
     * @return list<array{time: CarbonInterface, result: WorkflowRun}>
     */
    private function runsForEscalations(Workflow $workflow): array
    {
        return AiConversation::query()->oldest()->where('status', ConversationStatus::Escalated)->with('user:id,name')->get()
            ->map(fn (AiConversation $conversation): array => [
                'time' => $conversation->created_at,
                'result' => $this->rehearse($workflow, [
                    'conversation_id' => $conversation->getKey(),
                    'question' => $conversation->title,
                    'asked_by' => $conversation->user->name,
                ]),
            ])->all();
    }

    /**
     * @param  list<array<string, mixed>>  $payloads  The last one makes the run fail, which stays rare.
     * @return list<array{time: CarbonInterface, result: WorkflowRun}>
     */
    private function runsForPayloads(Workflow $workflow, array $payloads): array
    {
        $results = array_map(fn (array $payload): WorkflowRun => $this->rehearse($workflow, $payload), $payloads);
        $successes = array_values(array_filter($results, fn (WorkflowRun $run): bool => $run->status === RunStatus::Completed));

        return array_map(function (CarbonInterface $time) use ($results, $successes): array {
            $isFailure = $this->random->getInt(1, 100) <= 4;

            return [
                'time' => $time,
                'result' => $isFailure ? end($results) : $successes[$this->random->getInt(0, count($successes) - 1)],
            ];
        }, $this->moments(1, 6));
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
     * Times during the working day, oldest first, with quieter weekends and
     * more activity from week to week.
     *
     * @return list<CarbonInterface>
     */
    private function moments(int $minimum, int $maximum): array
    {
        $moments = [];

        for ($day = self::DAYS - 1; $day >= 0; $day--) {
            $date = now()->subDays($day)->startOfDay();
            $level = 1 - (1 - self::START_LEVEL) * $day / self::DAYS;
            $count = $date->isWeekend()
                ? $this->random->getInt(0, intdiv($maximum, 4))
                : (int) round($this->random->getInt($minimum, $maximum) * $level);

            for ($i = 0; $i < $count; $i++) {
                $moments[] = $date->copy()->addSeconds($this->random->getInt(8 * 3600, 18 * 3600));
            }
        }

        $moments = array_filter($moments, fn (CarbonInterface $moment): bool => $moment->isPast());
        sort($moments);

        return $moments;
    }
}
