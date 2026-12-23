<?php

namespace App\Evaluation;

use Illuminate\Support\Facades\File;

/**
 * The results of the last evaluation. They are a file in the repository, so every change in quality
 * is visible in its history.
 *
 * @phpstan-import-type EvaluationResult from QuestionEvaluator
 */
final class QualityReport
{
    /** @return ?array<string, mixed> */
    public static function latest(): ?array
    {
        return File::exists(self::path()) ? File::json(self::path(), JSON_THROW_ON_ERROR) : null;
    }

    /**
     * @param  list<EvaluationResult>  $results
     * @return array<string, mixed>
     */
    public static function save(string $documentName, string $model, array $results): array
    {
        $answerable = array_filter($results, fn (array $result): bool => $result['isAnswerable']);
        $unanswerable = array_filter($results, fn (array $result): bool => ! $result['isAnswerable']);

        $report = [
            'createdAt' => now()->toIso8601String(),
            'documentName' => $documentName,
            'model' => $model,
            'summary' => [
                'answerable' => count($answerable),
                'found' => count(array_filter($answerable, fn (array $result): bool => $result['isFound'])),
                'cited' => count(array_filter($answerable, fn (array $result): bool => $result['isCited'])),
                'correct' => count(array_filter($answerable, fn (array $result): bool => $result['isCorrect'])),
                'unanswerable' => count($unanswerable),
                'declined' => count(array_filter($unanswerable, fn (array $result): bool => $result['isCorrect'])),
                'averageSeconds' => round(array_sum(array_column($results, 'seconds')) / max(1, count($results)), 1),
            ],
            'results' => $results,
        ];

        File::put(self::path(), json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

        return $report;
    }

    private static function path(): string
    {
        return base_path(config()->string('assistant.quality_report'));
    }
}
