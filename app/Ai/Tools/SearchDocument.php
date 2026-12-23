<?php

namespace App\Ai\Tools;

use App\Documents\PassageSearch;
use App\Documents\ReadPassages;
use App\Models\Document;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class SearchDocument implements Tool
{
    public function __construct(
        private readonly Document $document,
        private readonly ReadPassages $readPassages,
        private readonly PassageSearch $passageSearch,
    ) {}

    public function description(): string
    {
        return 'Searches the document by meaning and by words, and returns the best passages with their number and page. Search for one subject at a time.';
    }

    public function handle(Request $request): string
    {
        /** @var array{query: string} $input */
        $input = $request->validate(['query' => ['required', 'string', 'max:300']]);
        $passages = $this->passageSearch->search($this->document, $input['query']);

        return $passages === [] ? 'Nothing found.' : $this->readPassages->add($passages);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('What to look for, in the language of the document.')->required(),
        ];
    }
}
