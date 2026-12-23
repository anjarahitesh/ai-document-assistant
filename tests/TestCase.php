<?php

namespace Tests;

use App\Models\Document;
use App\Models\Passage;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * A vector that points along one axis: the same axis means the same subject.
     *
     * @return list<float>
     */
    protected function vectorAlong(int $axis): array
    {
        return array_map(fn (int $index): float => $index === $axis ? 1.0 : 0.0, range(0, config()->integer('assistant.embedding_dimensions') - 1));
    }

    protected function addPassage(Document $document, string $text, int $pageNumber = 1, int $axis = 0, string $heading = ''): Passage
    {
        return Passage::create([
            'document_id' => $document->id,
            'position' => $document->passages()->count(),
            'page_number' => $pageNumber,
            'heading' => $heading,
            'text' => $text,
            'boxes' => [[0.1, 0.2, 0.5, 0.02]],
            'embedding' => $this->vectorAlong($axis),
        ]);
    }

    /**
     * A document in the workspace of the visitor who makes the next requests.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function documentOfVisitor(array $attributes = []): Document
    {
        $document = Document::factory()->create($attributes);
        $this->withSession(['workspace_id' => $document->workspace_id]);

        return $document;
    }
}
