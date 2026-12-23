<?php

namespace App\Documents;

/** A piece of a page that answers one kind of question, before it is stored. */
final readonly class PassageDraft
{
    /**
     * @param  string  $heading  The headings above the passage, "5. Illness › Doctor's note", or an empty string.
     * @param  list<array{float, float, float, float}>  $boxes  Where its lines are on the page.
     */
    public function __construct(
        public int $pageNumber,
        public string $heading,
        public string $text,
        public array $boxes,
    ) {}

    /** The headings belong to the meaning: "From the fourth day…" says little without "Doctor's note". */
    public function textForEmbedding(): string
    {
        return trim("{$this->heading}\n{$this->text}");
    }
}
