<?php

namespace App\Documents;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/** Reads the text of a PDF with PDF.js, the library that also shows the file in the browser. */
final class PdfReader
{
    private const int TIMEOUT_SECONDS = 60;

    private const int EXIT_INVALID_FILE = 2;

    private const int EXIT_PASSWORD = 3;

    public function __construct(
        private readonly string $nodeBinary,
        private readonly int $maxPages,
    ) {}

    /** @return list<PageText> */
    public function read(string $path): array
    {
        $result = Process::timeout(self::TIMEOUT_SECONDS)
            ->run([$this->nodeBinary, base_path('scripts/extract-text.mjs'), $path, (string) $this->maxPages]);

        if ($result->failed()) {
            throw match ($result->exitCode()) {
                self::EXIT_INVALID_FILE => new UnreadablePdf('The file is damaged or is not a PDF.'),
                self::EXIT_PASSWORD => new UnreadablePdf('The PDF is protected with a password. Remove it and upload the file again.'),
                default => new RuntimeException("The PDF reader failed: {$result->errorOutput()}"),
            };
        }

        /** @var array{pageCount: int, pages: list<array{number: int, lines: list<array{text: string, size: float, box: array{float, float, float, float}}>}>} $content */
        $content = json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR);

        if ($content['pageCount'] > $this->maxPages) {
            throw new UnreadablePdf("The PDF has {$content['pageCount']} pages. The limit is {$this->maxPages}.");
        }

        return array_map(fn (array $page): PageText => new PageText(
            $page['number'],
            array_map(fn (array $line): TextLine => new TextLine($line['text'], $line['size'], $line['box']), $page['lines']),
        ), $content['pages']);
    }
}
