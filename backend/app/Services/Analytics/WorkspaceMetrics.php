<?php

namespace App\Services\Analytics;

use App\Enums\ConversationStatus;
use App\Enums\LeadStatus;
use App\Enums\MessageRole;
use App\Enums\RunStatus;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\KnowledgeDocument;
use App\Models\Lead;
use App\Models\WorkflowRun;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

/**
 * Metrics for the active workspace, or for all of them when a super admin has
 * not chosen one. The workspace global scope decides which rows count.
 */
class WorkspaceMetrics
{
    private const HOT_LEAD_SCORE = 70;

    /**
     * @return array<string, mixed>
     */
    public function collect(CarbonInterface $since): array
    {
        return [
            'ai' => $this->ai($since),
            'workflows' => $this->workflows($since),
            'leads' => $this->leads(),
            'knowledge' => $this->knowledge(),
            'daily' => $this->daily($since),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ai(CarbonInterface $since): array
    {
        $conversations = AiConversation::query()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('count(*) as total, sum(case when status = ? then 1 else 0 end) as resolved', [ConversationStatus::Resolved->value])
            ->first();

        $answers = AiMessage::query()
            ->where('role', MessageRole::Assistant)
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('count(*) as total, avg(latency_ms) as latency, avg(confidence_score) as confidence')
            ->selectRaw('sum(prompt_tokens) as prompt_tokens, sum(completion_tokens) as completion_tokens')
            ->first();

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
    private function workflows(CarbonInterface $since): array
    {
        $runs = WorkflowRun::query()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('count(*) as total, avg(duration_ms) as duration')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as completed', [RunStatus::Completed->value])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as failed', [RunStatus::Failed->value])
            ->first();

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
        $summary = Lead::query()
            ->toBase()
            ->selectRaw('count(*) as total, avg(score) as score')
            ->selectRaw('sum(case when score >= ? then 1 else 0 end) as hot', [self::HOT_LEAD_SCORE])
            ->selectRaw(
                'sum(case when status not in (?, ?) then deal_value_cents else 0 end) as pipeline',
                [LeadStatus::Won->value, LeadStatus::Lost->value],
            )
            ->first();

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
        return (object) Lead::query()
            ->toBase()
            ->selectRaw("{$column} as label, count(*) as total")
            ->groupBy($column)
            ->pluck('total', 'label')
            ->map(fn (int|string $total): int => (int) $total)
            ->all();
    }

    /**
     * @return array{documents: int, tokens: int}
     */
    private function knowledge(): array
    {
        return [
            'documents' => KnowledgeDocument::query()->count(),
            'tokens' => (int) KnowledgeDocument::query()->sum('token_count'),
        ];
    }

    /**
     * One row per day, including days without activity.
     *
     * @return list<array<string, mixed>>
     */
    private function daily(CarbonInterface $since): array
    {
        $conversations = AiConversation::query()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as resolved', [ConversationStatus::Resolved->value])
            ->groupByRaw('date(created_at)')
            ->get()
            ->keyBy('day');

        $answers = AiMessage::query()
            ->where('role', MessageRole::Assistant)
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('date(created_at) as day, avg(latency_ms) as latency, sum(prompt_tokens + completion_tokens) as tokens')
            ->groupByRaw('date(created_at)')
            ->get()
            ->keyBy('day');

        $runs = WorkflowRun::query()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupByRaw('date(created_at)')
            ->pluck('total', 'day');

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
