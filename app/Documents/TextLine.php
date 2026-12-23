<?php

namespace App\Documents;

/** One line of a page. */
final readonly class TextLine
{
    /** @param  array{float, float, float, float}  $box  Left, top, width and height as shares of the page (0–1). */
    public function __construct(
        public string $text,
        public float $size,
        public array $box,
    ) {}

    public function bottom(): float
    {
        return $this->box[1] + $this->box[3];
    }
}
