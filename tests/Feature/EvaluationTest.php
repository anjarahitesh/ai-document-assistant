<?php

namespace Tests\Feature;

use App\Ai\Agents\DocumentAssistant;
use App\Evaluation\QuestionEvaluator;
use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Responses\Data\ToolCall;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EvaluationTest extends TestCase
{
    use RefreshDatabase;

    private const array LEAVE_QUESTION = ['question' => 'How much leave do I have?', 'pages' => [5], 'facts' => [['27'], ['31 march', 'march 31']]];

    private const array DOG_QUESTION = ['question' => 'Can I bring my dog?', 'pages' => [], 'facts' => []];

    protected function setUp(): void
    {
        parent::setUp();

        Embeddings::fake();
    }

    public function test_a_right_answer_passes_every_check(): void
    {
        $result = $this->evaluate(self::LEAVE_QUESTION, 'You have 27 days [1]. They expire on March 31 [1].');

        $this->assertSame([[5], [5], []], [$result['readPages'], $result['citedPages'], $result['missingFacts']]);
        $this->assertSame([true, true, true], [$result['isFound'], $result['isCited'], $result['isCorrect']]);
    }

    /** @param  list<string>  $missingFacts */
    #[DataProvider('incompleteAnswers')]
    public function test_a_fact_has_to_be_in_the_answer_itself(string $answer, array $missingFacts): void
    {
        $result = $this->evaluate(self::LEAVE_QUESTION, $answer);

        $this->assertSame($missingFacts, $result['missingFacts']);
        $this->assertFalse($result['isCorrect']);
    }

    /** @return array<string, array{string, list<string>}> */
    public static function incompleteAnswers(): array
    {
        return [
            'a fact is missing' => ['You have 27 days [1].', ['31 march']],
            'the number is a passage number' => ['Look at the leave rules, until 31 March [27].', ['27']],
            'the number is part of a larger one' => ['You have 1,270 or 27.5 hours until 31 March.', ['27']],
        ];
    }

    public function test_a_question_without_an_answer_has_to_be_declined(): void
    {
        $this->assertTrue($this->evaluate(self::DOG_QUESTION, '[none] The handbook does not mention dogs.')['isCorrect']);
        $this->assertFalse($this->evaluate(self::DOG_QUESTION, 'Yes, dogs are welcome.')['isCorrect']);
        $this->assertFalse($this->evaluate(self::LEAVE_QUESTION, '[none] It does not say. 27, 31 March')['isCorrect']);
    }

    public function test_the_command_saves_a_report_for_the_quality_page(): void
    {
        $reportPath = 'storage/framework/testing/quality-report.json';
        File::delete(base_path($reportPath));
        Storage::fake('local');
        config(['assistant.quality_report' => $reportPath, 'concurrency.default' => 'sync']);
        DocumentAssistant::fake(fn (): string => '[none] The document does not say it.');

        $this->getJson('/api/quality-report')->assertOk()->assertExactJson(['data' => null]);
        $this->assertSame(Command::SUCCESS, Artisan::call('assistant:evaluate'));

        $this->getJson('/api/quality-report')
            ->assertOk()
            ->assertJsonCount(39, 'data.results')
            ->assertJsonPath('data.summary.answerable', 32)
            ->assertJsonPath('data.summary.correct', 0)
            ->assertJsonPath('data.summary.unanswerable', 7)
            ->assertJsonPath('data.summary.declined', 7);
        $this->assertSame(0, Document::count(), 'The evaluation cleans up its document.');
        File::delete(base_path($reportPath));
    }

    /**
     * @param  array{question: string, pages: list<int>, facts: list<list<string>>}  $question
     * @return array<string, mixed>
     */
    private function evaluate(array $question, string $answer): array
    {
        $document = Document::factory()->create();
        $this->addPassage($document, 'Everyone has 27 days of paid leave.', pageNumber: 5);
        DocumentAssistant::fake([new ToolCall('1', 'SearchDocument', ['query' => 'leave']), $answer]);

        return app(QuestionEvaluator::class)->evaluate($document, $question);
    }
}
