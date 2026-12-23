<?php

namespace App\Evaluation;

use App\Ai\Agents\DocumentAssistant;
use App\Documents\PassageSearch;
use App\Models\Document;

/**
 * Asks one question from the evaluation set and checks the answer with fixed rules, so two runs can
 * be compared. No second AI model judges the first one.
 *
 * @phpstan-type EvaluationQuestion array{question: string, pages: list<int>, facts: list<list<string>>}
 * @phpstan-type EvaluationResult array{
 *     question: string, answer: string, isAnswerable: bool, expectedPages: list<int>, readPages: list<int>, citedPages: list<int>,
 *     missingFacts: list<string>, isFound: bool, isCited: bool, isCorrect: bool, seconds: float, inputTokens: int, outputTokens: int
 * }
 */
final class QuestionEvaluator
{
    public function __construct(private readonly PassageSearch $passageSearch) {}

    /**
     * @param  EvaluationQuestion  $evaluationQuestion  No pages means: the document does not answer it.
     * @return EvaluationResult
     */
    public function evaluate(Document $document, array $evaluationQuestion): array
    {
        ['question' => $question, 'pages' => $expectedPages, 'facts' => $facts] = $evaluationQuestion;

        $assistant = new DocumentAssistant($document, $this->passageSearch);
        $startedAt = microtime(true);
        $response = $assistant->prompt($question);
        $seconds = microtime(true) - $startedAt;

        $answer = trim($response->text);
        $isAnswerable = $expectedPages !== [];
        $isDeclined = str_starts_with($answer, DocumentAssistant::NOT_IN_DOCUMENT);
        $readPages = $assistant->readPassages->pageNumbers();
        $citedPages = array_values(array_unique(array_column($assistant->readPassages->citedIn($answer), 'pageNumber')));
        $missingFacts = $this->missingFacts($answer, $facts);

        return [
            'question' => $question,
            'answer' => $answer,
            'isAnswerable' => $isAnswerable,
            'expectedPages' => $expectedPages,
            'readPages' => $readPages,
            'citedPages' => $citedPages,
            'missingFacts' => $missingFacts,
            'isFound' => array_diff($expectedPages, $readPages) === [],
            'isCited' => array_diff($expectedPages, $citedPages) === [],
            'isCorrect' => $isAnswerable ? ! $isDeclined && $missingFacts === [] : $isDeclined,
            'seconds' => round($seconds, 1),
            'inputTokens' => $response->usage->inputTokens,
            'outputTokens' => $response->usage->outputTokens,
        ];
    }

    /**
     * @param  list<list<string>>  $facts  Each fact as the ways it can be written; one of them is enough.
     * @return list<string> The first way of writing every fact that is not in the answer.
     */
    private function missingFacts(string $answer, array $facts): array
    {
        // Without the passage numbers ("[2]" is not the fact "2") and without separators ("1,200" is "1200"). "27" is not in "27.5".
        $text = (string) preg_replace(['/\[\w+]/', '/(?<=\d)[,.](?=\d{3}\b)/', '/\s+/u'], ['', '', ' '], mb_strtolower($answer));

        $missingFacts = array_filter($facts, fn (array $spellings): bool => ! array_any(
            $spellings,
            fn (string $spelling): bool => preg_match('/(?<![\w.])'.preg_quote($spelling, '/').'(?!\w|[.,]\d)/u', $text) === 1,
        ));

        return array_column($missingFacts, 0);
    }
}
