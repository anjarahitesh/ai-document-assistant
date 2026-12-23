<?php

namespace App\Documents;

final readonly class PageText
{
    /** @param  list<TextLine>  $lines */
    public function __construct(
        public int $number,
        public array $lines,
    ) {}
}
