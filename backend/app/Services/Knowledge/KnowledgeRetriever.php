<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * BM25 ranking over the active workspace's passages (the workspace global scope
 * applies to every query here).
 *
 * The database narrows the search to passages holding at least one query term,
 * using JSON functions that MySQL 8, TiDB and SQLite all provide. Every passage
 * with a term is a candidate, so document frequencies are exact.
 */
class KnowledgeRetriever
{
    private const K1 = 1.4;

    private const B = 0.6;

    private const MAX_QUERY_TERMS = 24;

    private const SYNONYM_WEIGHT = 0.6;

    private const CONTEXT_WEIGHT = 0.35;

    private const TITLE_BOOST = 0.35;

    /** Passages scoring below this share of the best one are not worth citing. */
    private const RELATIVE_CUTOFF = 0.4;

    public function __construct(private TextAnalyzer $analyzer) {}

    /**
     * @param  string  $context  Earlier question in the conversation, used at a lower weight.
     */
    public function retrieve(string $question, string $context = '', ?int $limit = null): RetrievalResult
    {
        $concepts = $this->concepts($question, $context);

        if ($concepts === []) {
            return new RetrievalResult([], [], 0.0);
        }

        $terms = array_values(array_unique(array_merge(...array_map(
            fn (array $concept): array => array_map(strval(...), array_keys($concept['terms'])),
            $concepts,
        ))));

        $total = KnowledgeChunk::query()->count();
        $averageLength = max(1.0, (float) KnowledgeChunk::query()->avg('term_count'));
        $candidates = $this->candidates($terms);

        $titles = KnowledgeDocument::query()
            ->whereKey($candidates->pluck('document_id')->unique()->values())
            ->pluck('title', 'id');
        $titleTerms = $titles->map(fn (string $title): array => array_flip($this->analyzer->terms($title)));

        $concepts = $this->weigh($concepts, $candidates, $total);
        $totalWeight = array_sum(array_column($concepts, 'weight'));

        $scores = [];
        $covered = [];

        foreach ($candidates as $chunk) {
            $lengthPenalty = self::K1 * (1 - self::B + self::B * $chunk->term_count / $averageLength);
            $score = 0.0;
            $covered[$chunk->id] = [];

            foreach ($concepts as $index => $concept) {
                $match = $this->matchStrength($concept['terms'], $chunk->keywords_json);

                if ($match === 0.0) {
                    continue;
                }

                $inTitle = $this->matchStrength($concept['terms'], $titleTerms[$chunk->document_id] ?? []) > 0.0;
                $saturation = $match * (self::K1 + 1) / ($match + $lengthPenalty);
                $score += $concept['weight'] * $saturation * ($inTitle ? 1 + self::TITLE_BOOST : 1);
                $covered[$chunk->id][$index] = $concept['weight'] * min(1.0, max(array_intersect_key(
                    $concept['terms'],
                    $chunk->keywords_json,
                )));
            }

            $scores[$chunk->id] = $score;
        }

        arsort($scores);
        $best = reset($scores) ?: 0.0;
        $scores = array_slice(
            array_filter($scores, fn (float $score): bool => $score > 0 && $score >= $best * self::RELATIVE_CUTOFF),
            0,
            $limit ?? (int) config('nexusflow.knowledge.top_chunks'),
            true,
        );

        $contents = KnowledgeChunk::query()->whereKey(array_keys($scores))->pluck('content', 'id');
        $byId = $candidates->keyBy('id');
        $chunks = [];

        foreach ($scores as $id => $score) {
            $chunk = $byId[$id];
            $coverage = array_sum($covered[$id]) / $totalWeight;

            $chunks[] = new RetrievedChunk(
                documentId: $chunk->document_id,
                documentTitle: $titles[$chunk->document_id],
                chunkIndex: $chunk->chunk_index,
                content: $contents[$id],
                relevance: round(min(1.0, 0.65 * $coverage + 0.35 * min(1.0, $score / $totalWeight)), 3),
            );
        }

        return new RetrievalResult(
            $chunks,
            $this->termWeights($concepts),
            $this->confidence($chunks, array_intersect_key($covered, $scores), $totalWeight),
        );
    }

    /**
     * One entry per distinct word in the question, together with its synonyms.
     *
     * @return list<array{terms: array<string, float>, weight: float}>
     */
    private function concepts(string $question, string $context): array
    {
        $synonyms = $this->synonyms($question);
        $questionTerms = array_unique($this->analyzer->terms($question));
        $contextTerms = array_diff(array_unique($this->analyzer->terms($context)), $questionTerms);
        $concepts = [];

        foreach ($questionTerms as $term) {
            // Words the question uses itself stay concepts of their own.
            $equivalents = array_diff_key($synonyms[$term] ?? [], array_flip($questionTerms));
            $concepts[] = ['terms' => [$term => 1.0] + $equivalents, 'weight' => 1.0];
        }

        foreach ($contextTerms as $term) {
            $concepts[] = ['terms' => [$term => 1.0], 'weight' => self::CONTEXT_WEIGHT];
        }

        return array_slice($concepts, 0, self::MAX_QUERY_TERMS);
    }

    /**
     * @return array<string, array<string, float>> Question term => equivalent terms.
     */
    private function synonyms(string $question): array
    {
        $question = ' '.Str::lower($question).' ';
        $terms = $this->analyzer->terms($question);
        $synonyms = [];

        foreach (config('nexusflow.knowledge.synonyms') as $group) {
            $expansion = [];
            $matched = [];

            foreach ($group as $phrase) {
                $phraseTerms = $this->analyzer->terms($phrase);
                $isPhrase = count($phraseTerms) > 1;

                if (! $isPhrase) {
                    $expansion[$phraseTerms[0]] = self::SYNONYM_WEIGHT;
                }

                if ($isPhrase ? str_contains($question, $phrase) : in_array($phraseTerms[0], $terms, true)) {
                    array_push($matched, ...$phraseTerms);
                }
            }

            foreach ($matched as $term) {
                $synonyms[$term] = ($synonyms[$term] ?? []) + $expansion;
            }
        }

        return $synonyms;
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, KnowledgeChunk>
     */
    private function candidates(array $terms): Collection
    {
        return KnowledgeChunk::query()
            ->select(['id', 'document_id', 'chunk_index', 'keywords_json', 'term_count'])
            ->where(function (Builder $query) use ($terms): void {
                foreach ($terms as $term) {
                    $query->orWhereJsonContainsKey("keywords_json->{$term}");
                }
            })
            ->get();
    }

    /**
     * Rarer concepts count for more (inverse document frequency).
     *
     * @param  list<array{terms: array<string, float>, weight: float}>  $concepts
     * @param  Collection<int, KnowledgeChunk>  $candidates
     * @return list<array{terms: array<string, float>, weight: float}>
     */
    private function weigh(array $concepts, Collection $candidates, int $total): array
    {
        foreach ($concepts as $index => $concept) {
            $frequency = $candidates
                ->filter(fn (KnowledgeChunk $chunk): bool => array_intersect_key($concept['terms'], $chunk->keywords_json) !== [])
                ->count();

            $concepts[$index]['weight'] *= log(1 + ($total - $frequency + 0.5) / ($frequency + 0.5));
        }

        return $concepts;
    }

    /**
     * @param  array<string, float>  $terms
     * @param  array<string, int>  $frequencies
     */
    private function matchStrength(array $terms, array $frequencies): float
    {
        $strength = 0.0;

        foreach ($terms as $term => $weight) {
            // array_flip()ed title terms may map to 0, so test for the key itself.
            if (array_key_exists($term, $frequencies)) {
                $strength += $weight * max(1, $frequencies[$term]);
            }
        }

        return $strength;
    }

    /**
     * @param  list<array{terms: array<string, float>, weight: float}>  $concepts
     * @return array<string, float>
     */
    private function termWeights(array $concepts): array
    {
        $weights = [];

        foreach ($concepts as $concept) {
            foreach ($concept['terms'] as $term => $strength) {
                $weights[$term] = max($weights[$term] ?? 0.0, $concept['weight'] * $strength);
            }
        }

        return $weights;
    }

    /**
     * The best passage matters most; further passages can fill in what it lacks.
     *
     * @param  list<RetrievedChunk>  $chunks
     * @param  array<int, array<int, float>>  $covered
     */
    private function confidence(array $chunks, array $covered, float $totalWeight): float
    {
        if ($chunks === [] || $totalWeight <= 0) {
            return 0.0;
        }

        $union = [];

        foreach ($covered as $concepts) {
            foreach ($concepts as $index => $weight) {
                $union[$index] = max($union[$index] ?? 0.0, $weight);
            }
        }

        return round(min(0.99, 0.7 * $chunks[0]->relevance + 0.3 * array_sum($union) / $totalWeight), 3);
    }
}
