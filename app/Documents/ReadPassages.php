<?php

namespace App\Documents;

use App\Models\Passage;

/**
 * The passages the assistant has seen while answering one question. Each has a number the answer
 * refers to; a passage that is found again keeps its number.
 */
final class ReadPassages
{
    /** @var array<int, Passage> By number, from 1. */
    private array $passages = [];

    /**
     * Adds passages and writes them out for the assistant.
     *
     * @param  iterable<Passage>  $passages
     */
    public function add(iterable $passages): string
    {
        $texts = [];

        foreach ($passages as $passage) {
            $heading = $passage->heading === '' ? '' : " · {$passage->heading}";
            $texts[] = "[{$this->numberOf($passage)}] Page {$passage->page_number}{$heading}\n{$passage->text}";
        }

        return implode("\n\n", $texts);
    }

    /**
     * The passages an answer really refers to. Numbers the assistant was never given are left out.
     *
     * @return list<array{number: int, pageNumber: int, text: string, boxes: list<array{float, float, float, float}>}>
     */
    public function citedIn(string $answer): array
    {
        preg_match_all('/\[(\d+)]/', $answer, $matches);
        $numbers = array_unique(array_map(intval(...), $matches[1]));
        sort($numbers);

        return array_values(array_map(fn (int $number): array => [
            'number' => $number,
            'pageNumber' => $this->passages[$number]->page_number,
            'text' => $this->passages[$number]->text,
            'boxes' => $this->passages[$number]->boxes,
        ], array_filter($numbers, fn (int $number): bool => isset($this->passages[$number]))));
    }

    /** @return list<int> */
    public function pageNumbers(): array
    {
        return array_values(array_unique(array_map(fn (Passage $passage): int => $passage->page_number, $this->passages)));
    }

    private function numberOf(Passage $passage): int
    {
        foreach ($this->passages as $number => $known) {
            if ($known->is($passage)) {
                return $number;
            }
        }

        $number = count($this->passages) + 1;
        $this->passages[$number] = $passage;

        return $number;
    }
}
