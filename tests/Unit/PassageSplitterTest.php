<?php

namespace Tests\Unit;

use App\Documents\PageText;
use App\Documents\PassageDraft;
use App\Documents\PassageSplitter;
use App\Documents\TextLine;
use PHPUnit\Framework\TestCase;

class PassageSplitterTest extends TestCase
{
    public function test_a_heading_starts_a_passage_and_names_it(): void
    {
        $passages = $this->split([[
            ['4. Leave', 18, 0.10],
            ['Annual leave', 14, 0.20],
            ['Everyone has 27 days', 10, 0.25],
            ['of paid leave.', 10, 0.27],
            ['Special leave', 14, 0.40],
            ['Moving house gives one day.', 10, 0.45],
        ]]);

        $this->assertCount(2, $passages);
        $this->assertSame('4. Leave › Annual leave', $passages[0]->heading);
        $this->assertSame('Everyone has 27 days of paid leave.', $passages[0]->text);
        $this->assertCount(2, $passages[0]->boxes);
        $this->assertSame('4. Leave › Special leave', $passages[1]->heading);
    }

    public function test_a_passage_never_crosses_a_page_but_keeps_its_heading(): void
    {
        $passages = $this->split([
            [['Illness', 14, 0.80], ['Call your manager', 10, 0.90], ['7', 10, 0.97]],
            [['before half past nine.', 10, 0.10], ['8', 10, 0.97]],
        ]);

        $this->assertSame([1, 2], array_column($passages, 'pageNumber'));
        $this->assertSame(['Illness', 'Illness'], array_column($passages, 'heading'));
        // The page numbers at the bottom are not part of the text.
        $this->assertSame(['Call your manager', 'before half past nine.'], array_column($passages, 'text'));
    }

    public function test_a_heading_over_two_lines_stays_one_heading(): void
    {
        $passages = $this->split([[
            ['Working from home', 14, 0.10],
            ['and abroad', 14, 0.13],
            ['Office staff can work from home up to three days per week.', 10, 0.20],
        ]]);

        $this->assertSame('Working from home and abroad', $passages[0]->heading);
    }

    public function test_long_text_is_cut_at_a_paragraph(): void
    {
        $lines = [];

        foreach (range(0, 2) as $paragraph) {
            foreach (range(0, 5) as $line) {
                $lines[] = [str_repeat('word ', 18)."p{$paragraph}l{$line}.", 10, 0.05 + $paragraph * 0.2 + $line * 0.021];
            }
        }

        $passages = $this->split([$lines]);

        $this->assertGreaterThan(1, count($passages));

        foreach ($passages as $passage) {
            $this->assertStringStartsWith('word', $passage->text);
            $this->assertStringEndsWith('l5.', $passage->text);
        }
    }

    public function test_pages_without_text_give_no_passages(): void
    {
        $this->assertSame([], $this->split([[], []]));
    }

    /**
     * @param  list<list<array{string, int, float}>>  $pages  Lines as text, size and top.
     * @return list<PassageDraft>
     */
    private function split(array $pages): array
    {
        return (new PassageSplitter)->split(array_map(
            fn (int $index, array $lines): PageText => new PageText($index + 1, array_map(
                fn (array $line): TextLine => new TextLine($line[0], $line[1], [0.1, $line[2], 0.8, 0.018]),
                $lines,
            )),
            array_keys($pages),
            $pages,
        ));
    }
}
