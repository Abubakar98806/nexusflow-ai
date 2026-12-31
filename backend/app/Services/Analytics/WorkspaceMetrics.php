<?php

namespace App\Services\Analytics;

use App\Repositories\Contracts\AiConversationRepositoryInterface;
use App\Repositories\Contracts\AiMessageRepositoryInterface;
use App\Repositories\Contracts\KnowledgeDocumentRepositoryInterface;
use App\Repositories\Contracts\LeadRepositoryInterface;
use App\Repositories\Contracts\WorkflowRunRepositoryInterface;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Arr;

/**
 * Metrics for the active workspace, or for all of them when a super admin has
 * not chosen one. The workspace global scope decides which rows count.
 */
class WorkspaceMetrics
{
    private const HOT_LEAD_SCORE = 70;

    public function __construct(
        private AiConversationRepositoryInterface $conversations,
        private AiMessageRepositoryInterface $messages,
        private WorkflowRunRepositoryInterface $runs,
        private LeadRepositoryInterface $leads,
        private KnowledgeDocumentRepositoryInterface $documents,
    ) {}

    /**
     * The given days up to and including today, next to the same number of days before.
     *
     * @return array<string, mixed>
     */
    public function collect(CarbonInterface $since, int $days): array
    {
        $tomorrow = now()->addDay()->startOfDay();

        return [
            'ai' => $this->ai($since, $tomorrow),
            'workflows' => $this->workflows($since, $tomorrow),
            'leads' => ['added' => $this->leads->countBetween($since, $tomorrow), ...$this->leads()],
            'knowledge' => $this->knowledge(),
            'daily' => $this->daily($since),
            'previous' => $this->summary($since->copy()->subDays($days), $since),
        ];
    }

    /**
     * The figures worth comparing between two periods.
     *
     * @return array<string, mixed>
     */
    private function summary(CarbonInterface $from, CarbonInterface $until): array
    {
        return [
            'ai' => Arr::only($this->ai($from, $until), ['conversations', 'deflection_rate', 'answers', 'avg_response_latency_ms']),
            'workflows' => Arr::only($this->workflows($from, $until), ['executions', 'success_rate']),
            'leads' => ['added' => $this->leads->countBetween($from, $until)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ai(CarbonInterface $from, CarbonInterface $until): array
    {
        $conversations = $this->conversations->totalsBetween($from, $until);
        $answers = $this->messages->answerTotalsBetween($from, $until);

        $total = (int) $conversations->total;
        $resolved = (int) $conversations->resolved;

        return [
            'conversations' => $total,
            'resolved_by_ai' => $resolved,
            'escalated' => $total - $resolved,
            // Share of conversations closed without a person, in percent.
            'deflection_rate' => $this->percentage($resolved, $total),
            'answers' => (int) $answers->total,
            'avg_response_latency_ms' => (int) round((float) $answers->latency),
            'avg_confidence_score' => round((float) $answers->confidence, 3),
            'token_usage' => [
                'prompt' => (int) $answers->prompt_tokens,
                'completion' => (int) $answers->completion_tokens,
                'total' => (int) $answers->prompt_tokens + (int) $answers->completion_tokens,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function workflows(CarbonInterface $from, CarbonInterface $until): array
    {
        $runs = $this->runs->totalsBetween($from, $until);
        $completed = (int) $runs->completed;
        $failed = (int) $runs->failed;

        return [
            'executions' => (int) $runs->total,
            'completed' => $completed,
            'failed' => $failed,
            'success_rate' => $this->percentage($completed, $completed + $failed),
            'avg_duration_ms' => (int) round((float) $runs->duration),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function leads(): array
    {
        $summary = $this->leads->totals(self::HOT_LEAD_SCORE);

        return [
            'total' => (int) $summary->total,
            'hot' => (int) $summary->hot,
            'avg_score' => round((float) $summary->score, 1),
            'open_pipeline' => (int) $summary->pipeline / 100,
            'by_status' => $this->leadCountsBy('status'),
            'by_sentiment' => $this->leadCountsBy('sentiment'),
            'by_intent' => $this->leadCountsBy('intent'),
        ];
    }

    /**
     * @return object JSON object even when empty.
     */
    private function leadCountsBy(string $column): object
    {
        return (object) $this->leads->countsBy($column)->all();
    }

    /**
     * @return array{documents: int, tokens: int}
     */
    private function knowledge(): array
    {
        return [
            'documents' => $this->documents->count(),
            'tokens' => $this->documents->tokenTotal(),
        ];
    }

    /**
     * One row per day, including days without activity.
     *
     * @return list<array<string, mixed>>
     */
    private function daily(CarbonInterface $since): array
    {
        $conversations = $this->conversations->dailyTotalsSince($since);
        $answers = $this->messages->dailyAnswerTotalsSince($since);
        $runs = $this->runs->dailyCountsSince($since);

        $rows = [];

        foreach (CarbonPeriod::create($since, now()->startOfDay()) as $date) {
            $day = $date->toDateString();
            $total = (int) ($conversations[$day]->total ?? 0);

            $rows[] = [
                'date' => $day,
                'conversations' => $total,
                'deflection_rate' => $this->percentage((int) ($conversations[$day]->resolved ?? 0), $total),
                'avg_response_latency_ms' => (int) round((float) ($answers[$day]->latency ?? 0)),
                'tokens' => (int) ($answers[$day]->tokens ?? 0),
                'workflow_executions' => (int) ($runs[$day] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Null when there is nothing to measure, so an idle period does not read as 0 %.
     */
    private function percentage(int $part, int $whole): ?float
    {
        return $whole === 0 ? null : round($part / $whole * 100, 1);
    }
}
