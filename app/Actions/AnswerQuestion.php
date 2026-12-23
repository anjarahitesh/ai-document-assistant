<?php

namespace App\Actions;

use App\Ai\Agents\DocumentAssistant;
use App\Documents\PassageSearch;
use App\Enums\QuestionStatus;
use App\Http\Resources\QuestionResource;
use App\Models\Document;
use App\Models\Question;
use Generator;
use Illuminate\Http\StreamedEvent;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use RuntimeException;
use Throwable;

/** Lets the assistant answer a question and passes on every step while it happens. */
final class AnswerQuestion
{
    public function __construct(private readonly PassageSearch $passageSearch) {}

    /** @return Generator<int, StreamedEvent> Ends with "done" (the finished question) or "failed". */
    public function handle(Document $document, Question $question): Generator
    {
        $assistant = new DocumentAssistant($document, $this->passageSearch);
        $answer = '';
        $usage = new TextUsage;

        try {
            foreach ($assistant->stream($question->question) as $event) {
                if ($event instanceof ToolCall) {
                    // Text before a search is the assistant thinking aloud. The answer comes after the last one.
                    $answer = '';
                    yield new StreamedEvent('searching', ['query' => $event->toolCall->arguments['query'] ?? null]);
                } elseif ($event instanceof TextDelta) {
                    $answer .= $event->delta;
                    yield new StreamedEvent('delta', ['text' => $event->delta]);
                } elseif ($event instanceof StreamEnd) {
                    $usage = $event->usage;
                }
            }

            if (trim($answer) === '') {
                throw new RuntimeException('The assistant gave an empty answer.');
            }

            $question->update([
                'answer' => trim($answer),
                'citations' => $assistant->readPassages->citedIn($answer),
                'status' => QuestionStatus::Answered,
                'input_tokens' => $usage->inputTokens,
                'output_tokens' => $usage->outputTokens,
            ]);

            yield new StreamedEvent('done', (new QuestionResource($question))->resolve());
        } catch (Throwable $exception) {
            report($exception);
            yield new StreamedEvent('failed', ['message' => 'The answer could not be finished. Try again in a moment.']);
        } finally {
            // Also reached when the visitor leaves halfway.
            if ($question->status === QuestionStatus::Answering) {
                $question->update(['status' => QuestionStatus::Failed]);
            }
        }
    }
}
