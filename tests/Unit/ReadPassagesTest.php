<?php

namespace Tests\Unit;

use App\Documents\ReadPassages;
use App\Models\Passage;
use Tests\TestCase;

class ReadPassagesTest extends TestCase
{
    public function test_a_passage_keeps_its_number_when_it_is_found_again(): void
    {
        $readPassages = new ReadPassages;
        $readPassages->add([$this->passage(10, 5), $this->passage(20, 6)]);
        $text = $readPassages->add([$this->passage(20, 6), $this->passage(30, 7)]);

        $this->assertStringContainsString("[2] Page 6 · Leave\nText of passage 20", $text);
        $this->assertStringContainsString('[3] Page 7', $text);
        $this->assertSame([5, 6, 7], $readPassages->pageNumbers());
    }

    public function test_only_passages_that_were_read_can_be_cited(): void
    {
        $readPassages = new ReadPassages;
        $readPassages->add([$this->passage(10, 5), $this->passage(20, 6)]);

        $citations = $readPassages->citedIn('You have 27 days [2]. More after ten years [2][9].');

        $this->assertSame([2], array_column($citations, 'number'));
        $this->assertSame([6], array_column($citations, 'pageNumber'));
        $this->assertSame([[[0.1, 0.2, 0.5, 0.02]]], array_column($citations, 'boxes'));
    }

    private function passage(int $id, int $pageNumber): Passage
    {
        return (new Passage)->forceFill([
            'id' => $id,
            'page_number' => $pageNumber,
            'heading' => 'Leave',
            'text' => "Text of passage {$id}",
            'boxes' => [[0.1, 0.2, 0.5, 0.02]],
        ]);
    }
}
