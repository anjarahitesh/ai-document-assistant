<?php

namespace Tests\Feature;

use App\Documents\PassageSearch;
use App\Models\Document;
use App\Models\Passage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use Tests\TestCase;

class PassageSearchTest extends TestCase
{
    use RefreshDatabase;

    private const int ILLNESS = 1;

    private const int TRAVEL = 2;

    private const int OTHER = 3;

    protected function setUp(): void
    {
        parent::setUp();

        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_map(
            fn (string $input): array => $this->vectorAlong(str_contains($input, 'sick') ? self::ILLNESS : self::OTHER),
            $prompt->inputs,
        ));
    }

    public function test_it_finds_a_passage_with_the_same_meaning_in_other_words(): void
    {
        $document = Document::factory()->create();
        $this->addPassage($document, 'Hotels cost up to 130 euros.', axis: self::TRAVEL);
        $illness = $this->addPassage($document, 'Report ill before 09:30.', axis: self::ILLNESS);

        $this->assertTrue($this->search($document, 'I am sick today')[0]->is($illness));
    }

    public function test_it_finds_a_passage_with_the_same_words(): void
    {
        $document = Document::factory()->create();
        $this->addPassage($document, 'Report ill before 09:30.', axis: self::ILLNESS);
        $form = $this->addPassage($document, 'Use form TX-4410 for accidents.', axis: self::TRAVEL);

        $this->assertTrue($this->search($document, 'What is TX-4410?')[0]->is($form));
    }

    public function test_a_passage_that_matches_both_ways_comes_first(): void
    {
        $document = Document::factory()->create();
        $this->addPassage($document, 'Your sick colleague in the hotel.', axis: self::TRAVEL);
        $this->addPassage($document, 'Report ill before 09:30.', axis: self::ILLNESS);
        $both = $this->addPassage($document, 'Sick pay is 80 percent.', axis: self::ILLNESS);

        $this->assertTrue($this->search($document, 'sick pay')[0]->is($both));
    }

    public function test_it_stays_inside_the_document(): void
    {
        $document = Document::factory()->create();
        $own = $this->addPassage($document, 'Hotels cost up to 130 euros.', axis: self::TRAVEL);
        $this->addPassage(Document::factory()->create(), 'Sick pay is 80 percent.', axis: self::ILLNESS);

        $this->assertSame([$own->id], array_column($this->search($document, 'sick pay'), 'id'));
    }

    /** A person can type anything, also signs that mean something in a full text search. */
    public function test_signs_in_the_question_do_no_harm(): void
    {
        $document = Document::factory()->create();
        $this->addPassage($document, 'Hotels cost up to 130 euros.');

        foreach (["it's & | ! ( ) :* <-> \\", '???', "'; DROP TABLE passages; --"] as $query) {
            $this->assertCount(1, $this->search($document, $query));
        }
    }

    /** @return list<Passage> */
    private function search(Document $document, string $query): array
    {
        return app(PassageSearch::class)->search($document, $query);
    }
}
