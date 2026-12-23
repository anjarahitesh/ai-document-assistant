<?php

namespace Tests\Feature;

use App\Documents\PdfReader;
use App\Documents\UnreadablePdf;
use Tests\TestCase;

class PdfReaderTest extends TestCase
{
    private const string HANDBOOK = 'samples/employee-handbook.pdf';

    public function test_it_reads_every_page_with_the_place_of_each_line(): void
    {
        $pages = app(PdfReader::class)->read(resource_path(self::HANDBOOK));

        $this->assertCount(13, $pages);
        $this->assertSame(5, $pages[4]->number);

        $line = array_find($pages[4]->lines, fn ($line): bool => $line->text === 'Moving house, once every two years | 1');
        $this->assertNotNull($line, 'The cells of a table row belong to one line.');

        foreach ($line->box as $share) {
            $this->assertGreaterThan(0, $share);
            $this->assertLessThan(1, $share);
        }
    }

    public function test_it_says_what_is_wrong_with_a_file_it_cannot_read(): void
    {
        $this->expectExceptionObject(new UnreadablePdf('The file is damaged or is not a PDF.'));

        app(PdfReader::class)->read(base_path('composer.json'));
    }

    public function test_it_refuses_a_file_with_too_many_pages(): void
    {
        config(['assistant.max_pages' => 5]);
        $this->expectExceptionObject(new UnreadablePdf('The PDF has 13 pages. The limit is 5.'));

        app(PdfReader::class)->read(resource_path(self::HANDBOOK));
    }
}
