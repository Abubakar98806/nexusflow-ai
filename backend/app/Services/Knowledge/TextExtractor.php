<?php

namespace App\Services\Knowledge;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;
use ZipArchive;

/**
 * Reads the text of an uploaded document. Word headings, lists and tables, and
 * what looks like a heading in a PDF, become markdown, so the document is split
 * into passages where its author split it.
 */
class TextExtractor
{
    /** File extensions that can be read. */
    public const EXTENSIONS = ['txt', 'md', 'markdown', 'pdf', 'docx'];

    private const WORD_NAMESPACE = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /** Unpacked size of the text of a Word file. Stops archives made to fill the memory. */
    private const MAX_WORD_BYTES = 20 * 1024 * 1024;

    private const MAX_PDF_STREAM_BYTES = 64 * 1024 * 1024;

    private const MAX_HEADING_LENGTH = 80;

    /** Share of the full width below which a line did not reach the margin. */
    private const SHORT_LINE = 0.75;

    /**
     * @throws UnreadableDocumentException
     */
    public function extract(string $path, string $extension): string
    {
        return match (strtolower($extension)) {
            'pdf' => $this->pdf($path),
            'docx' => $this->word($path),
            default => self::withoutByteOrderMark((string) file_get_contents($path)),
        };
    }

    /**
     * Some editors save a byte order mark, which would hide the first heading.
     */
    public static function withoutByteOrderMark(string $text): string
    {
        return str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;
    }

    private function pdf(string $path): string
    {
        $config = new Config;
        $config->setRetainImageContent(false);
        $config->setDecodeMemoryLimit(self::MAX_PDF_STREAM_BYTES);

        try {
            $pages = (new Parser([], $config))->parseFile($path)->getPages();
            $text = implode("\n\n", array_map(fn ($page): string => $page->getText(), $pages));
        } catch (Throwable $exception) {
            throw new UnreadableDocumentException(
                str_contains(strtolower($exception->getMessage()), 'secured')
                    ? 'This PDF is protected. Save a copy without protection and add that.'
                    : 'This PDF could not be read. Save it again as a PDF, or paste its text instead.',
                previous: $exception,
            );
        }

        $text = $this->reflow(mb_scrub($text));

        if ($text === '') {
            throw new UnreadableDocumentException('This PDF holds no text, only pictures of pages. Paste the text instead.');
        }

        return $text;
    }

    /**
     * Joins the printed lines of a page into paragraphs again.
     */
    private function reflow(string $text): string
    {
        $lines = array_map(
            fn (string $line): string => trim((string) preg_replace('/[^\S\n]+/u', ' ', $line)),
            preg_split('/\R/u', $text),
        );
        $fullWidth = max(array_map(mb_strlen(...), $lines));

        /** @var list<array{is_heading: bool, text: string}> $blocks */
        $blocks = [];
        $current = '';
        $close = function () use (&$blocks, &$current): void {
            if ($current !== '') {
                $blocks[] = ['is_heading' => false, 'text' => $current];
            }

            $current = '';
        };

        foreach ($lines as $index => $line) {
            if ($line === '') {
                $close();
            } elseif (preg_match('/^(?:[•●▪◦‣·]|[-*–](?=\s))\s*(.+)$/u', $line, $match)) {
                $close();
                $current = "- {$match[1]}";
            } elseif ($this->isHeading($line, $current, $lines[$index + 1] ?? '')) {
                $close();
                $blocks[] = ['is_heading' => true, 'text' => $line];
            } else {
                $current = $current === '' ? $line : "{$current} {$line}";

                // A sentence that ends well before the margin ends its paragraph.
                if (preg_match('/[.!?]$/u', $line) === 1 && mb_strlen($line) < $fullWidth * self::SHORT_LINE) {
                    $close();
                }
            }
        }

        $close();

        // List items belong together; everything else is a paragraph of its own.
        return trim((string) preg_replace('/^(- .+)\n\n(?=- )/mu', "$1\n", implode("\n\n", $this->markHeadings($blocks))));
    }

    /**
     * One or two short lines in a row are a title and a subtitle. More of them
     * are the rows of a table: only the first, and one that text follows, are headings.
     *
     * @param  list<array{is_heading: bool, text: string}>  $blocks
     * @return list<string>
     */
    private function markHeadings(array $blocks): array
    {
        $result = [];
        $run = [];
        $close = function (bool $isTextNext) use (&$result, &$run): void {
            $first = array_shift($run);
            $last = $run !== [] && ($isTextNext || count($run) === 1) ? array_pop($run) : null;

            array_push($result, ...array_filter([
                $first === null ? '' : "## {$first}",
                implode("\n", $run),
                $last === null ? '' : "## {$last}",
            ]));
            $run = [];
        };

        foreach ($blocks as ['is_heading' => $isHeading, 'text' => $text]) {
            if ($isHeading) {
                $run[] = $text;

                continue;
            }

            $close(true);
            $result[] = $text;
        }

        $close(false);

        return $result;
    }

    /**
     * A short line that starts like a title, does not end like a sentence and
     * does not continue the one before it.
     */
    private function isHeading(string $line, string $before, string $after): bool
    {
        return mb_strlen($line) <= self::MAX_HEADING_LENGTH
            && preg_match('/^(?:\d+(?:\.\d+)*[.)]?\s+)?\p{Lu}/u', $line) === 1
            && preg_match('/[.,;:!?]$/u', $line) === 0
            && ($before === '' || preg_match('/[.!?:]$/u', $before) === 1)
            && preg_match('/^\p{Lu}|^\d|^[•●▪◦‣·\-*–]|^$/u', $after) === 1
            && substr_count($line, ' ') <= 10;
    }

    private function word(string $path): string
    {
        $archive = new ZipArchive;

        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw new UnreadableDocumentException('This Word file could not be opened. Save it again as .docx.');
        }

        $entry = $archive->statName('word/document.xml');
        $xml = $entry !== false && $entry['size'] <= self::MAX_WORD_BYTES ? $archive->getFromName('word/document.xml') : false;
        $archive->close();

        $document = new DOMDocument;

        if ($xml === false || str_contains($xml, '<!DOCTYPE') || ! @$document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new UnreadableDocumentException('This Word file could not be read. Save it again as .docx, or paste its text instead.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', self::WORD_NAMESPACE);
        $blocks = [];

        foreach ($xpath->query('/w:document/w:body/*') as $element) {
            $blocks[] = match ($element->localName) {
                'p' => $this->wordParagraph($xpath, $element),
                'tbl' => $this->wordTable($xpath, $element),
                default => '',
            };
        }

        $text = trim(implode("\n\n", array_filter($blocks, fn (string $block): bool => $block !== '')));

        if ($text === '') {
            throw new UnreadableDocumentException('This Word file holds no text.');
        }

        return (string) preg_replace('/^(- .+)\n\n(?=- )/mu', "$1\n", $text);
    }

    private function wordParagraph(DOMXPath $xpath, DOMElement $paragraph): string
    {
        $text = $this->wordText($xpath, $paragraph);

        if ($text === '') {
            return '';
        }

        $style = (string) $xpath->evaluate('string(w:pPr/w:pStyle/@w:val)', $paragraph);

        if (preg_match('/^(?:heading|berschrift|titre)\s*([1-6])$/i', $style, $match)) {
            return str_repeat('#', (int) $match[1])." {$text}";
        }

        if (strcasecmp($style, 'Title') === 0) {
            return "# {$text}";
        }

        return $xpath->evaluate('boolean(w:pPr/w:numPr)', $paragraph) ? "- {$text}" : $text;
    }

    private function wordTable(DOMXPath $xpath, DOMElement $table): string
    {
        $rows = [];

        foreach ($xpath->query('w:tr', $table) as $row) {
            $cells = [];

            foreach ($xpath->query('w:tc', $row) as $cell) {
                $cells[] = str_replace('|', '/', $this->wordText($xpath, $cell));
            }

            $rows[] = '| '.implode(' | ', $cells).' |';

            if (count($rows) === 1) {
                $rows[] = '|'.str_repeat(' --- |', count($cells));
            }
        }

        return implode("\n", $rows);
    }

    private function wordText(DOMXPath $xpath, DOMElement $element): string
    {
        $text = '';

        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br', $element) as $part) {
            $text .= $part->localName === 't' ? $part->textContent : ' ';
        }

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
