<?php

namespace App\Services\Ai;

use App\Services\Knowledge\RetrievalResult;
use App\Services\Knowledge\RetrievedChunk;
use App\Services\Knowledge\TextAnalyzer;
use Illuminate\Support\Str;

/**
 * Answers from the retrieved passages alone by quoting the statements that best
 * match the question. Needs no network access.
 */
class ExtractiveSynthesizer
{
    private const MAX_STATEMENTS = 6;

    /** Statements scoring below this share of the best one are left out. */
    private const RELATIVE_CUTOFF = 0.7;

    /** A list under a matching heading answers the question even if its items repeat none of its words. */
    private const HEADING_WEIGHT = 1.0;

    private const SNIPPET_LENGTH = 280;

    public function __construct(private TextAnalyzer $analyzer) {}

    /**
     * Answer text whose [n] markers refer to the n-th retrieved chunk.
     */
    public function compose(RetrievalResult $result): string
    {
        $statements = $this->rankedStatements($result);

        if ($statements === []) {
            return '';
        }

        $cutoff = $statements[0]['score'] * self::RELATIVE_CUTOFF;
        $selected = collect($statements)
            ->filter(fn (array $statement): bool => $statement['score'] >= $cutoff)
            ->unique(fn (array $statement): string => Str::lower($statement['text']))
            ->take(self::MAX_STATEMENTS)
            ->sortBy([['chunk', 'asc'], ['position', 'asc']])
            ->values();

        $titles = $selected
            ->map(fn (array $statement): string => $result->chunks[$statement['chunk']]->documentTitle)
            ->unique();
        $lines = $selected->map(fn (array $statement): string => $statement['text'].' ['.($statement['chunk'] + 1).']');

        $source = $titles->count() === 1 ? $titles->first() : 'your knowledge base';

        return $lines->count() === 1
            ? "According to {$source}: {$lines->first()}"
            : "According to {$source}:\n\n- ".$lines->implode("\n- ");
    }

    /**
     * The part of a passage that best matches the question.
     *
     * @param  array<string, float>  $termWeights
     */
    public function snippet(RetrievedChunk $chunk, array $termWeights): string
    {
        $statements = $this->analyzer->statements($chunk->content);

        if ($statements === []) {
            return Str::limit(trim($chunk->content), self::SNIPPET_LENGTH);
        }

        $scores = array_map(fn (string $statement): float => $this->score($statement, $termWeights), $statements);

        return Str::limit($statements[array_search(max($scores), $scores, true)], self::SNIPPET_LENGTH);
    }

    /**
     * @return list<array{text: string, chunk: int, position: int, score: float}>
     */
    private function rankedStatements(RetrievalResult $result): array
    {
        $ranked = [];

        foreach ($result->chunks as $index => $chunk) {
            $headingScore = self::HEADING_WEIGHT * $this->score($this->sectionHeading($chunk), $result->termWeights);

            foreach ($this->analyzer->statements($chunk->content) as $position => $statement) {
                $own = $this->score($statement, $result->termWeights);

                if ($own <= 0 && $headingScore <= 0) {
                    continue;
                }

                $ranked[] = [
                    'text' => $statement,
                    'chunk' => $index,
                    'position' => $position,
                    'score' => ($own + $headingScore) * (0.5 + 0.5 * $chunk->relevance),
                ];
            }
        }

        usort($ranked, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return $ranked;
    }

    /**
     * The innermost heading of the passage's heading path.
     */
    private function sectionHeading(RetrievedChunk $chunk): string
    {
        return preg_match('/\A#\s+(?:.+ › )?(.+)$/mu', $chunk->content, $match) ? $match[1] : '';
    }

    /**
     * @param  array<string, float>  $termWeights
     */
    private function score(string $text, array $termWeights): float
    {
        return array_sum(array_intersect_key($termWeights, array_flip($this->analyzer->terms($text))));
    }
}
