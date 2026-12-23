<?php

namespace App\Ai\Tools;

use App\Documents\ReadPassages;
use App\Models\Document;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class ReadPage implements Tool
{
    public function __construct(
        private readonly Document $document,
        private readonly ReadPassages $readPassages,
    ) {}

    public function description(): string
    {
        return "Returns the whole text of one page. Use it when the question names a page, or read the first pages to learn what the document is about. The document has {$this->document->page_count} pages.";
    }

    public function handle(Request $request): string
    {
        /** @var array{page: int} $input */
        $input = $request->validate(['page' => ['required', 'integer', 'min:1']]);
        $passages = $this->document->passages()->where('page_number', $input['page'])->orderBy('position')->get();

        return $passages->isEmpty() ? 'This page has no text.' : $this->readPassages->add($passages);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['page' => $schema->integer()->min(1)->required()];
    }
}
