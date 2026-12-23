<?php

namespace App\Documents;

/**
 * Cuts pages into passages: a heading with the paragraphs below it. A passage never crosses a page,
 * so every quote has exactly one page number.
 */
final class PassageSplitter
{
    private const int MAX_LENGTH = 1_000;

    /** Text this much larger than the body is a heading. */
    private const float HEADING_RATIO = 1.05;

    private const int MAX_HEADING_LENGTH = 150;

    /** White space of more than this share of a line starts a new paragraph. */
    private const float PARAGRAPH_GAP = 0.65;

    /**
     * @param  list<PageText>  $pages
     * @return list<PassageDraft>
     */
    public function split(array $pages): array
    {
        $bodySize = $this->findBodySize($pages);
        $passages = [];
        /** @var array<string, string> $headings Heading by text size, largest first. */
        $headings = [];

        foreach ($pages as $page) {
            /** @var list<TextLine> $lines */
            $lines = [];

            foreach ($page->lines as $index => $line) {
                if ($this->isPageNumber($line)) {
                    continue;
                }

                if ($this->isHeading($line, $bodySize)) {
                    $this->addPassage($passages, $page, $headings, $lines);
                    $lines = [];
                    $headings = $this->placeHeading($headings, $line, $page->lines[$index - 1] ?? null);

                    continue;
                }

                if ($this->length($lines) + mb_strlen($line->text) > self::MAX_LENGTH && $this->startsParagraph($line, $lines)) {
                    $this->addPassage($passages, $page, $headings, $lines);
                    $lines = [];
                }

                $lines[] = $line;
            }

            $this->addPassage($passages, $page, $headings, $lines);
        }

        return $passages;
    }

    /**
     * @param  list<PassageDraft>  $passages
     * @param  array<string, string>  $headings
     * @param  list<TextLine>  $lines
     */
    private function addPassage(array &$passages, PageText $page, array $headings, array $lines): void
    {
        if ($lines === []) {
            return;
        }

        $passages[] = new PassageDraft(
            $page->number,
            implode(' › ', $headings),
            $this->joinLines($lines),
            array_map(fn (TextLine $line): array => $line->box, $lines),
        );
    }

    /** @param  list<TextLine>  $lines */
    private function joinLines(array $lines): string
    {
        $text = '';

        foreach ($lines as $index => $line) {
            $separator = match (true) {
                $index === 0 => '',
                $this->startsParagraph($line, array_slice($lines, 0, $index)) => "\n",
                default => ' ',
            };
            $text .= $separator.$line->text;
        }

        return $text;
    }

    /**
     * A new paragraph follows white space. When a passage is far too long without any, every line may start one.
     *
     * @param  list<TextLine>  $previousLines
     */
    private function startsParagraph(TextLine $line, array $previousLines): bool
    {
        $previous = end($previousLines);

        if ($previous === false) {
            return false;
        }

        $gap = $line->box[1] - $previous->bottom();

        return $gap > $line->box[3] * self::PARAGRAPH_GAP
            || $gap < -$line->box[3]
            || $this->length($previousLines) > self::MAX_LENGTH * 1.5;
    }

    /** @param  list<TextLine>  $lines */
    private function length(array $lines): int
    {
        return array_sum(array_map(fn (TextLine $line): int => mb_strlen($line->text) + 1, $lines));
    }

    /**
     * Puts a heading in its place: it replaces the headings of the same size and smaller.
     *
     * @param  array<string, string>  $headings
     * @return array<string, string>
     */
    private function placeHeading(array $headings, TextLine $line, ?TextLine $previousLine): array
    {
        $size = $this->sizeKey($line);
        $isSecondLine = $previousLine !== null
            && $previousLine->size === $line->size
            && isset($headings[$size])
            && str_ends_with($headings[$size], $previousLine->text);

        if ($isSecondLine) {
            $headings[$size] .= " {$line->text}";

            return $headings;
        }

        $largerHeadings = array_filter($headings, fn (string $key): bool => (float) $key > $line->size, ARRAY_FILTER_USE_KEY);

        return [...$largerHeadings, $size => $line->text];
    }

    private function isHeading(TextLine $line, float $bodySize): bool
    {
        return $line->size > $bodySize * self::HEADING_RATIO && mb_strlen($line->text) <= self::MAX_HEADING_LENGTH;
    }

    private function isPageNumber(TextLine $line): bool
    {
        return preg_match('/^(?:page\s*)?\d{1,4}(?:\s*(?:\/|of)\s*\d{1,4})?$/i', $line->text) === 1;
    }

    /** One decimal always stays, because PHP turns the array key "12" into a number. */
    private function sizeKey(TextLine $line): string
    {
        return number_format($line->size, 1, '.', '');
    }

    /**
     * The size most of the text is set in.
     *
     * @param  list<PageText>  $pages
     */
    private function findBodySize(array $pages): float
    {
        $lengthBySize = [];

        foreach ($pages as $page) {
            foreach ($page->lines as $line) {
                $size = $this->sizeKey($line);
                $lengthBySize[$size] = ($lengthBySize[$size] ?? 0) + mb_strlen($line->text);
            }
        }

        arsort($lengthBySize);

        return (float) array_key_first($lengthBySize);
    }
}
