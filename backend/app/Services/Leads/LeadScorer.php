<?php

namespace App\Services\Leads;

use App\Enums\LeadIntent;
use App\Enums\LeadSentiment;
use App\Models\Lead;
use App\Services\Knowledge\TextAnalyzer;
use Illuminate\Support\Str;

/**
 * Explainable lead scoring. Reads sentiment and intent from what the lead wrote
 * and combines them with fit signals into a score from 0 to 100.
 */
class LeadScorer
{
    private const BASE_POINTS = 20;

    private const POSITIVE = [
        'great', 'excellent', 'impressed', 'impressive', 'love', 'happy', 'excited', 'ready', 'perfect', 'recommend',
        'recommended', 'keen', 'thanks', 'helpful', 'interested', 'good', 'smooth', 'pleased', 'confident',
    ];

    private const NEGATIVE = [
        'frustrated', 'frustrating', 'disappointed', 'disappointing', 'unhappy', 'bad', 'poor', 'terrible', 'slow',
        'late', 'delayed', 'complaint', 'issue', 'problem', 'missed', 'broken', 'expensive', 'unacceptable', 'cancel',
        'wrong', 'worried', 'failed', 'confusing',
    ];

    private const NEGATIONS = ['not', 'no', 'never', 'without', 'isn', 'wasn', 'aren', 'don', 'didn', 'doesn', 'hardly'];

    /** Checked in order; on a tie the first intent wins. */
    private const INTENT_PHRASES = [
        'cancellation' => ['cancel', 'terminate', 'switching away', 'close our account', 'end our contract', 'leave'],
        'purchase' => [
            'sign', 'contract', 'purchase', 'buy', 'move forward', 'get started', 'go ahead', 'proposal', 'roll out',
            'rollout', 'procurement', 'start date', 'ready to',
        ],
        'pricing' => ['price', 'pricing', 'quote', 'cost', 'rates', 'discount', 'budget', 'volume tier', 'fees'],
        'integration' => ['api', 'integrate', 'integration', 'webhook', 'erp', 'sap', 'netsuite', 'salesforce', 'connect to', 'sso'],
        'support' => ['issue', 'problem', 'help with', 'broken', 'late', 'delayed', 'missed', 'wrong', 'complaint', 'failed'],
    ];

    private const URGENT = ['this week', 'this month', 'this quarter', 'asap', 'urgent', 'immediately', 'by friday', 'deadline', 'end of month'];

    private const DECISION_MAKER = '/\b(chief|c[efoti]o|coo|ciso|vp|vice president|head|director|founder|owner|president|partner)\b/i';

    private const FREE_MAIL = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'proton.me'];

    public function __construct(private TextAnalyzer $analyzer) {}

    /**
     * @return array{sentiment: LeadSentiment, intent: LeadIntent}
     */
    public function classify(string $text): array
    {
        return ['sentiment' => $this->sentiment($text), 'intent' => $this->intent($text)];
    }

    /**
     * Sets sentiment, intent, score and the factors behind it. Does not save.
     */
    public function apply(Lead $lead): Lead
    {
        $message = (string) $lead->message;
        ['sentiment' => $sentiment, 'intent' => $intent] = $this->classify($message);

        $factors = array_filter([
            'Starting score' => self::BASE_POINTS,
            "Intent: {$intent->value}" => match ($intent) {
                LeadIntent::Purchase => 30,
                LeadIntent::Pricing => 20,
                LeadIntent::Integration => 15,
                LeadIntent::Information => 5,
                LeadIntent::Support => -5,
                LeadIntent::Cancellation => -20,
            },
            "Sentiment: {$sentiment->value}" => match ($sentiment) {
                LeadSentiment::Positive => 10,
                LeadSentiment::Neutral => 0,
                LeadSentiment::Negative => -10,
            },
            'Company size' => match (true) {
                $lead->company_size >= 1000 => 12,
                $lead->company_size >= 200 => 8,
                $lead->company_size >= 50 => 4,
                default => 0,
            },
            'Deal value' => match (true) {
                $lead->deal_value_cents >= 10_000_000 => 12,
                $lead->deal_value_cents >= 3_000_000 => 8,
                $lead->deal_value_cents >= 1_000_000 => 4,
                default => 0,
            },
            'Decision maker' => preg_match(self::DECISION_MAKER, (string) $lead->job_title) ? 10 : 0,
            'Time pressure' => Str::contains($message, self::URGENT, ignoreCase: true) ? 6 : 0,
            'Personal email address' => in_array(Str::lower(Str::after($lead->email, '@')), self::FREE_MAIL, true) ? -8 : 0,
        ]);

        return $lead->fill([
            'sentiment' => $sentiment,
            'intent' => $intent,
            'score' => max(0, min(100, array_sum($factors))),
            'score_factors_json' => array_map(
                fn (string $label, int $points): array => ['label' => $label, 'points' => $points],
                array_keys($factors),
                $factors,
            ),
        ]);
    }

    private function sentiment(string $text): LeadSentiment
    {
        preg_match_all('/\p{L}+/u', Str::lower($text), $matches);
        $words = $matches[0];
        $balance = 0;

        foreach ($words as $index => $word) {
            $value = (int) in_array($word, self::POSITIVE, true) - (int) in_array($word, self::NEGATIVE, true);
            $isNegated = array_intersect(array_slice($words, max(0, $index - 3), min(3, $index)), self::NEGATIONS) !== [];
            $balance += $isNegated ? -$value : $value;
        }

        return match (true) {
            $balance > 0 => LeadSentiment::Positive,
            $balance < 0 => LeadSentiment::Negative,
            default => LeadSentiment::Neutral,
        };
    }

    private function intent(string $text): LeadIntent
    {
        $haystack = ' '.implode(' ', $this->analyzer->terms($text)).' ';
        $best = LeadIntent::Information;
        $bestHits = 0;

        foreach (self::INTENT_PHRASES as $intent => $phrases) {
            $hits = 0;

            foreach ($phrases as $phrase) {
                $hits += (int) str_contains($haystack, ' '.implode(' ', $this->analyzer->terms($phrase)).' ');
            }

            if ($hits > $bestHits) {
                [$best, $bestHits] = [LeadIntent::from($intent), $hits];
            }
        }

        return $best;
    }
}
