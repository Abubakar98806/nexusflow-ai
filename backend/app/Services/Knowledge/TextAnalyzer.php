<?php

namespace App\Services\Knowledge;

use Illuminate\Support\Str;

/**
 * Dependency-free text processing shared by indexing, retrieval and scoring.
 */
class TextAnalyzer
{
    private const MIN_TERM_LENGTH = 2;

    private const MAX_TERM_LENGTH = 40;

    private const STOP_WORDS = [
        'a', 'about', 'after', 'all', 'also', 'am', 'an', 'and', 'any', 'are', 'as', 'at', 'be', 'been', 'being', 'but',
        'by', 'can', 'could', 'did', 'do', 'does', 'don', 'for', 'from', 'get', 'give', 'go', 'had', 'has', 'have', 'he',
        'her', 'his', 'how', 'if', 'in', 'into', 'is', 'it', 'its', 'just', 'know', 'let', 'like', 'll', 'may', 'me',
        'might', 'much', 'must', 'my', 'need', 'needed', 'no', 'not', 'of', 'on', 'or', 'our', 'out', 'please', 're', 'shall',
        'she', 'should', 'so', 'some', 'such', 'tell', 'than', 'that', 'the', 'their', 'them', 'then', 'there', 'these',
        'they', 'this', 'those', 'to', 'too', 'up', 'us', 've', 'very', 'want', 'was', 'we', 'were', 'what', 'when',
        'where', 'which', 'who', 'why', 'will', 'with', 'would', 'you', 'your',
    ];

    /**
     * Stemmed search terms in reading order. Terms have at least two characters,
     * so a term => frequency map never encodes as a JSON list.
     *
     * @return list<string>
     */
    public function terms(string $text): array
    {
        preg_match_all('/\p{N}+(?:[.,]\p{N}+)+|[\p{L}\p{N}]+/u', Str::lower($text), $matches);

        $terms = [];

        foreach ($matches[0] as $word) {
            if (in_array($word, self::STOP_WORDS, true)) {
                continue;
            }

            $term = $this->stem($word);
            $length = mb_strlen($term);

            if ($length >= self::MIN_TERM_LENGTH && $length <= self::MAX_TERM_LENGTH) {
                $terms[] = $term;
            }
        }

        return $terms;
    }

    /**
     * Light English stemmer: plural, -ing, -ed, -ion and final -e. Other scripts
     * and words with digits pass through unchanged.
     */
    public function stem(string $word): string
    {
        if (strlen($word) <= 3 || ! ctype_alpha($word)) {
            return $word;
        }

        if (str_ends_with($word, 'ies') && strlen($word) > 4) {
            $word = substr($word, 0, -3).'y';
        } elseif (str_ends_with($word, 'sses')) {
            $word = substr($word, 0, -2);
        } elseif (str_ends_with($word, 's') && ! preg_match('/(ss|us|is)$/', $word)) {
            $word = substr($word, 0, -1);
        }

        foreach (['ing', 'ed'] as $suffix) {
            $base = substr($word, 0, -strlen($suffix));

            if (str_ends_with($word, $suffix) && strlen($base) >= 3 && preg_match('/[aeiouy]/', $base)) {
                $word = preg_replace('/([bdfgmnprt])\1$/', '$1', $base);
                break;
            }
        }

        if (preg_match('/^.{3,}[st]ion$/', $word)) {
            $word = substr($word, 0, -3);
        }

        $base = rtrim($word, 'e');

        return strlen($base) >= 3 ? $base : $word;
    }

    /**
     * Approximate LLM token count (about four characters per token).
     */
    public function tokenCount(string $text): int
    {
        return (int) ceil(mb_strlen(trim($text)) / 4);
    }

    /**
     * Quotable statements in a passage: sentences, list items and table rows
     * (rewritten as "Column: value" pairs). Headings are left out.
     *
     * @return list<string>
     */
    public function statements(string $markdown): array
    {
        $statements = [];
        $paragraph = [];
        $tableHeader = null;

        $flush = function () use (&$paragraph, &$statements): void {
            if ($paragraph !== []) {
                array_push($statements, ...$this->sentences(implode(' ', $paragraph)));
                $paragraph = [];
            }
        };

        foreach (preg_split('/\R/u', $markdown) as $line) {
            $line = trim($line);

            if (str_starts_with($line, '|')) {
                $flush();
                $cells = array_map(trim(...), explode('|', trim($line, '| ')));

                if (preg_match('/^[|\s:\-]+$/', $line)) {
                    continue;
                }

                if ($tableHeader === null) {
                    $tableHeader = $cells;

                    continue;
                }

                $statements[] = $this->plain($this->tableRow($tableHeader, $cells));

                continue;
            }

            $tableHeader = null;

            if ($line === '' || preg_match('/^#{1,6}\s/', $line)) {
                $flush();

                continue;
            }

            if (preg_match('/^(?:[-*+]|\d+[.)])\s+(.*)$/u', $line, $item)) {
                $flush();
                $statements[] = $this->plain($item[1]);

                continue;
            }

            $paragraph[] = $line;
        }

        $flush();

        return array_values(array_filter($statements, fn (string $statement): bool => $statement !== ''));
    }

    /**
     * @return list<string>
     */
    public function sentences(string $text): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+(?=[\p{Lu}\p{N}"“(])/u', $this->plain($text)) ?: [];

        return array_values(array_filter(array_map(trim(...), $sentences)));
    }

    /**
     * @param  list<string>  $header
     * @param  list<string>  $cells
     */
    private function tableRow(array $header, array $cells): string
    {
        $pairs = [];

        foreach (array_slice($cells, 1, null, true) as $index => $cell) {
            $pairs[] = isset($header[$index]) ? "{$header[$index]}: {$cell}" : $cell;
        }

        return $pairs === [] ? $cells[0] : $cells[0].' – '.implode('; ', $pairs);
    }

    private function plain(string $markdown): string
    {
        $text = preg_replace(['/!?\[([^\]]*)\]\([^)]*\)/u', '/(\*\*|__|`)/', '/\s+/u'], ['$1', '', ' '], $markdown);

        return trim($text);
    }
}
