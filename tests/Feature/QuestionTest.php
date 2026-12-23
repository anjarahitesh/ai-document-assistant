<?php

namespace Tests\Feature;

use App\Actions\AnswerQuestion;
use App\Ai\Agents\DocumentAssistant;
use App\Documents\PassageSearch;
use App\Enums\DocumentStatus;
use App\Enums\QuestionStatus;
use App\Models\Document;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Responses\Data\ToolCall;
use RuntimeException;
use Tests\TestCase;

class QuestionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Embeddings::fake();
    }

    public function test_the_answer_is_streamed_and_saved_with_its_source(): void
    {
        $document = $this->documentOfVisitor();
        $this->addPassage($document, 'Everyone has 27 days of paid leave.', pageNumber: 5);
        DocumentAssistant::fake([new ToolCall('1', 'SearchDocument', ['query' => 'annual leave']), 'You have 27 days [1].']);

        $events = $this->ask($document, ' How many days off do I get? ');

        $this->assertSame(['query' => 'annual leave'], $events[0]['searching']);
        $this->assertSame('You have 27 days [1].', implode('', array_column(array_column($events, 'delta'), 'text')));

        $question = Question::sole();
        $finishedQuestion = $this->last($events)['done'];
        $this->assertSame($question->id, $finishedQuestion['id']);
        $this->assertSame('How many days off do I get?', $finishedQuestion['question']);
        $this->assertSame([[
            'number' => 1,
            'pageNumber' => 5,
            'text' => 'Everyone has 27 days of paid leave.',
            'boxes' => [[0.1, 0.2, 0.5, 0.02]],
        ]], $finishedQuestion['citations']);

        $this->getJson("/api/documents/{$document->id}/questions")->assertJsonPath('data.0', $finishedQuestion);
    }

    public function test_a_page_can_be_read_as_a_whole(): void
    {
        $document = $this->documentOfVisitor();
        $this->addPassage($document, 'First part.', pageNumber: 2);
        $this->addPassage($document, 'Second part.', pageNumber: 2);
        DocumentAssistant::fake([new ToolCall('1', 'ReadPage', ['page' => 2]), 'Two parts [1][2].']);

        $events = $this->ask($document, 'What is on page 2?');

        $this->assertSame(['First part.', 'Second part.'], array_column($this->last($events)['done']['citations'], 'text'));
    }

    public function test_a_source_the_assistant_never_read_is_not_a_citation(): void
    {
        $document = $this->documentOfVisitor();
        $this->addPassage($document, 'Everyone has 27 days of paid leave.');
        DocumentAssistant::fake(['You have 30 days [1].']);

        $events = $this->ask($document, 'How many days off do I get?');

        $this->assertSame([], $this->last($events)['done']['citations']);
    }

    public function test_a_failed_answer_is_reported_and_can_be_asked_again(): void
    {
        $document = $this->documentOfVisitor();
        DocumentAssistant::fake(fn () => throw new RuntimeException('Service down.'));

        $events = $this->ask($document, 'How many days off do I get?');

        $this->assertSame(['message' => 'The answer could not be finished. Try again in a moment.'], $this->last($events)['failed']);
        $this->assertSame(QuestionStatus::Failed, Question::sole()->status);
    }

    public function test_a_question_is_closed_when_the_visitor_leaves_halfway(): void
    {
        $document = $this->documentOfVisitor();
        $question = $document->questions()->create(['question' => 'How many days off do I get?', 'status' => QuestionStatus::Answering]);
        DocumentAssistant::fake(['You have 27 days of leave.']);

        $events = app(AnswerQuestion::class)->handle($document, $question);
        $this->assertSame(['text' => 'You'], $events->current()->data);
        unset($events);

        $this->assertSame(QuestionStatus::Failed, $question->refresh()->status);
        $this->getJson("/api/documents/{$document->id}/questions")->assertJsonCount(0, 'data');
    }

    public function test_the_assistant_remembers_earlier_answers_without_their_passage_numbers(): void
    {
        $document = $this->documentOfVisitor();
        $document->questions()->create(['question' => 'Hotel in Paris?', 'answer' => 'Up to 190 euros [2].', 'status' => QuestionStatus::Answered]);
        $document->questions()->create(['question' => 'A dog?', 'answer' => '[none] It does not say.', 'status' => QuestionStatus::Answered]);
        $document->questions()->create(['question' => 'Broken?', 'answer' => '', 'status' => QuestionStatus::Failed]);

        $messages = (new DocumentAssistant($document, app(PassageSearch::class)))->messages();

        $this->assertSame(
            ['Hotel in Paris?', 'Up to 190 euros.', 'A dog?', 'It does not say.'],
            array_map(fn (Message $message): ?string => $message->content, $messages),
        );
    }

    public function test_a_question_has_to_be_there_and_short(): void
    {
        $document = $this->documentOfVisitor();

        $this->postJson("/api/documents/{$document->id}/questions", ['question' => '  '])->assertUnprocessable();
        $this->postJson("/api/documents/{$document->id}/questions", ['question' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Keep the question under 500 characters.');
    }

    public function test_a_document_in_preparation_takes_no_questions(): void
    {
        $document = $this->documentOfVisitor(['status' => DocumentStatus::Preparing]);

        $this->postJson("/api/documents/{$document->id}/questions", ['question' => 'Ready?'])
            ->assertConflict()
            ->assertJsonPath('message', 'This document is not ready for questions yet.');
    }

    public function test_the_number_of_questions_is_limited_per_visitor_and_for_everyone(): void
    {
        DocumentAssistant::fake(fn (): string => '[none] It does not say.');
        config(['assistant.limits.questions_per_day_for_everyone' => 3, 'assistant.limits.questions_per_day' => 2]);
        $document = $this->documentOfVisitor();

        $this->ask($document, 'One?');
        $this->ask($document, 'Two?');
        $this->postJson("/api/documents/{$document->id}/questions", ['question' => 'Three?'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'You have reached the number of questions for today. Come back tomorrow.');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5']);
        $this->ask($document, 'Three?');
        $this->postJson("/api/documents/{$document->id}/questions", ['question' => 'Four?'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'This demo has reached its number of questions for today. Come back tomorrow.');
    }

    /**
     * @param  list<array<string, mixed>>  $events
     * @return array<string, mixed>
     */
    private function last(array $events): array
    {
        return $events[count($events) - 1];
    }

    /** @return list<array<string, mixed>> The streamed events as name => data. */
    private function ask(Document $document, string $question): array
    {
        $content = $this->postJson("/api/documents/{$document->id}/questions", ['question' => $question])->assertOk()->streamedContent();

        preg_match_all('/^event: (\w+)\ndata: (.*)$/m', $content, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): array => [$match[1] => json_decode($match[2], true, flags: JSON_THROW_ON_ERROR)], $matches);
    }
}
