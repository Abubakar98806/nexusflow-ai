<?php

namespace App\Services\Knowledge;

/**
 * Splits text or markdown into passages that make sense on their own: sections
 * are kept together where they fit, and every passage starts with its heading path.
 */
class DocumentChunker
{
    public function __construct(private TextAnalyzer $analyzer) {}

    /**
     * @return list<string>
     */
    public function chunk(string $content, int $maxCharacters): array
    {
        $chunks = [];

        foreach ($this->sections($content) as [$path, $body]) {
            $heading = $path === [] ? '' : '# '.implode(' › ', $path)."\n\n";

            foreach ($this->pack($body, $maxCharacters) as $passage) {
                $chunks[] = $heading.$passage;
            }
        }

        // A document made of headings only is still searchable.
        return $chunks ?: $this->pack(trim($content), $maxCharacters);
    }

    /**
     * @return list<array{0: list<string>, 1: string}>
     */
    private function sections(string $content): array
    {
        $sections = [];
        $headings = [];
        $body = [];
        $insideCode = false;

        $close = function () use (&$sections, &$headings, &$body): void {
            $text = trim(implode("\n", $body));

            if ($text !== '') {
                $sections[] = [array_values($headings), $text];
            }

            $body = [];
        };

        foreach (preg_split('/\R/u', $content) as $line) {
            if (str_starts_with(ltrim($line), '```')) {
                $insideCode = ! $insideCode;
            }

            if (! $insideCode && preg_match('/^(#{1,6})\s+(.+?)\s*#*$/u', $line, $match)) {
                $close();
                $level = strlen($match[1]);
                $headings = array_filter($headings, fn (int $existing): bool => $existing < $level, ARRAY_FILTER_USE_KEY);
                $headings[$level] = mb_substr($match[2], 0, 160);

                continue;
            }

            $body[] = rtrim($line);
        }

        $close();

        return $sections;
    }

    /**
     * Greedily fills passages with whole paragraphs, breaking a paragraph only
     * when it is longer than a passage.
     *
     * @return list<string>
     */
    private function pack(string $body, int $maxCharacters): array
    {
        $passages = [];
        $current = '';

        foreach ($this->blocks($body, $maxCharacters) as [$block, $separator]) {
            $candidate = $current === '' ? $block : $current.$separator.$block;

            if ($current !== '' && mb_strlen($candidate) > $maxCharacters) {
                $passages[] = $current;
                $candidate = $block;
            }

            $current = $candidate;
        }

        if ($current !== '') {
            $passages[] = $current;
        }

        return $passages;
    }

    /**
     * Pieces that fit in a passage, each with the separator that joins it to the previous one.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function blocks(string $body, int $maxCharacters): array
    {
        $blocks = [];

        foreach (preg_split('/\R\s*\R/u', $body) as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph) <= $maxCharacters) {
                $blocks[] = [$paragraph, "\n\n"];

                continue;
            }

            $isMultiline = preg_match('/\R/u', $paragraph) === 1;
            $parts = $isMultiline ? preg_split('/\R/u', $paragraph) : $this->analyzer->sentences($paragraph);

            foreach (array_values($parts) as $index => $part) {
                foreach ($this->hardWrap($part, $maxCharacters) as $piece) {
                    $blocks[] = [$piece, $index === 0 ? "\n\n" : ($isMultiline ? "\n" : ' ')];
                }
            }
        }

        return $blocks;
    }

    /**
     * @return list<string>
     */
    private function hardWrap(string $text, int $maxCharacters): array
    {
        $pieces = [];

        while (mb_strlen($text) > $maxCharacters) {
            $break = mb_strrpos(mb_substr($text, 0, $maxCharacters), ' ') ?: $maxCharacters;
            $pieces[] = trim(mb_substr($text, 0, $break));
            $text = trim(mb_substr($text, $break));
        }

        return $text === '' ? $pieces : [...$pieces, $text];
    }
}
