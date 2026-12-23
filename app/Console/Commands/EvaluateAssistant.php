<?php

namespace App\Console\Commands;

use App\Actions\AddDocument;
use App\Enums\DocumentStatus;
use App\Evaluation\QualityReport;
use App\Evaluation\QuestionEvaluator;
use App\Models\Document;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @phpstan-import-type EvaluationQuestion from QuestionEvaluator
 * @phpstan-import-type EvaluationResult from QuestionEvaluator
 */
class EvaluateAssistant extends Command
{
    private const int QUESTIONS_AT_ONCE = 4;

    private const string DOCUMENT_NAME = 'Employee handbook (sample).pdf';

    protected $signature = 'assistant:evaluate {--only= : Ask only the questions that contain this text, without saving a report}';

    protected $description = 'Ask the fixed questions about the sample handbook and measure the answers (uses the AI provider)';

    public function handle(AddDocument $addDocument): int
    {
        // The document is prepared here and now, not by a queue worker.
        config(['queue.default' => 'sync']);
        $document = $addDocument->handle((string) Str::uuid(), self::DOCUMENT_NAME, resource_path('samples/employee-handbook.pdf'))->refresh();

        try {
            if ($document->status !== DocumentStatus::Ready) {
                $this->error("The handbook could not be prepared: {$document->failure_reason}");

                return self::FAILURE;
            }

            $results = $this->evaluate($document);
        } finally {
            $document->delete();
            Storage::delete($document->filePath());
        }

        $this->showResults($results);

        if ($this->option('only') === null) {
            $report = QualityReport::save(self::DOCUMENT_NAME, config()->string('ai.providers.openai.models.text.default'), $results);
            $this->table(array_keys($report['summary']), [$report['summary']]);
        }

        return self::SUCCESS;
    }

    /** @return list<EvaluationResult> */
    private function evaluate(Document $document): array
    {
        /** @var list<EvaluationQuestion> $questions */
        $questions = File::json(resource_path('evaluation/questions.json'), JSON_THROW_ON_ERROR);
        $questions = array_values(array_filter($questions, fn (array $question): bool => str_contains($question['question'], (string) $this->option('only'))));

        $progress = $this->output->createProgressBar(count($questions));
        $results = [];

        foreach (array_chunk($questions, self::QUESTIONS_AT_ONCE) as $chunk) {
            $tasks = array_map(fn (array $question): Closure => $this->evaluationOf($document, $question), $chunk);
            array_push($results, ...Concurrency::run($tasks));
            $progress->advance(count($chunk));
        }

        $progress->finish();
        $this->newLine(2);

        return $results;
    }

    /**
     * A task of its own process, so several questions run at the same time.
     *
     * @param  EvaluationQuestion  $question
     * @return Closure(): EvaluationResult
     */
    private function evaluationOf(Document $document, array $question): Closure
    {
        return static fn (): array => app(QuestionEvaluator::class)->evaluate($document, $question);
    }

    /** @param  list<EvaluationResult>  $results */
    private function showResults(array $results): void
    {
        foreach ($results as $result) {
            $isPassed = $result['isFound'] && $result['isCited'] && $result['isCorrect'];

            if ($isPassed && $this->option('only') === null) {
                continue;
            }

            $this->line(($isPassed ? '<info>passed</info> ' : '<error>failed</error> ').$result['question']);
            $this->line("  {$result['answer']}");
            $this->line('  expected pages '.json_encode($result['expectedPages']).', read '.json_encode($result['readPages'])
                .', cited '.json_encode($result['citedPages']).', missing facts '.json_encode($result['missingFacts']));
        }
    }
}
