import { CircleCheck, CircleX } from 'lucide-react';
import { useQualityReport } from '@/api/queries';
import type { EvaluationResult, QualityReport } from '@/api/types';
import { ErrorNotice } from '@/components/ErrorNotice';
import { PageHeading } from '@/components/PageHeading';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { Skeleton } from '@/components/ui/Skeleton';
import { parseAnswer } from '@/features/questions/parseAnswer';
import { formatDateTime } from '@/lib/format';

export function QualityPage() {
    const { data: report, error, refetch } = useQualityReport();

    return (
        <>
            <PageHeading title="How good are the answers?">
                A fixed set of questions about the sample handbook, checked with fixed rules: is the right page found,
                is it named as the source, are the facts in the answer. Some questions have no answer in the handbook;
                there the assistant has to say so.
            </PageHeading>
            <div className="mt-8">
                {error && <ErrorNotice onRetry={() => void refetch()}>{error.message}</ErrorNotice>}
                {report === undefined && !error && <Skeleton />}
                {report === null && (
                    <Card className="p-8 text-center text-muted">
                        No measurement yet. It is made with <code>php artisan assistant:evaluate</code>.
                    </Card>
                )}
                {report && <Report report={report} />}
            </div>
        </>
    );
}

function Report({ report: { summary, results, model, createdAt } }: { report: QualityReport }) {
    const measures = [
        { label: 'Right page found', count: summary.found, total: summary.answerable },
        { label: 'Right page named as source', count: summary.cited, total: summary.answerable },
        { label: 'Facts correct', count: summary.correct, total: summary.answerable },
        { label: 'Said “not in the document” when it was not', count: summary.declined, total: summary.unanswerable },
    ];

    return (
        <>
            <dl className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {measures.map(({ label, count, total }) => (
                    <Card key={label} className="flex flex-col-reverse justify-end p-5">
                        <dt className="mt-1 text-sm text-muted">{label}</dt>
                        <dd className="text-3xl font-semibold tracking-tight">
                            {count}
                            <span className="text-base font-normal text-muted"> of {total}</span>
                        </dd>
                    </Card>
                ))}
            </dl>
            <p className="mt-4 text-sm text-muted">
                Measured on {formatDateTime(createdAt)} with {model}. An answer took {summary.averageSeconds} seconds on
                average.
            </p>

            <h2 className="mt-12 font-semibold tracking-tight">Every question</h2>
            <Card className="mt-3">
                <ul className="divide-y divide-line">
                    {results.map((result) => (
                        <li key={result.question}>
                            <ResultDetails result={result} />
                        </li>
                    ))}
                </ul>
            </Card>
        </>
    );
}

function ResultDetails({ result }: { result: EvaluationResult }) {
    const problems = findProblems(result);

    return (
        <details className="group text-sm">
            <summary className="flex cursor-pointer items-center gap-4 px-4 py-3 hover:bg-ink/3">
                <span className="min-w-0 flex-1 font-medium">{result.question}</span>
                {problems.length === 0 ? (
                    <Badge tone="good">
                        <CircleCheck className="size-3" aria-hidden="true" />
                        Passed
                    </Badge>
                ) : (
                    <Badge tone="danger">
                        <CircleX className="size-3" aria-hidden="true" />
                        Failed
                    </Badge>
                )}
            </summary>
            <div className="space-y-2 px-4 pb-4 text-muted">
                {parseAnswer(result.answer, [])
                    .flatMap(({ lines }) => lines)
                    .map((line, index) => (
                        <p key={index} className="text-ink">
                            {line.filter((part) => typeof part === 'string')}
                        </p>
                    ))}
                <p>
                    {result.isAnswerable
                        ? `The answer is on page ${result.expectedPages.join(' and ')}. Named as source: ${result.citedPages.length > 0 ? `page ${result.citedPages.join(', ')}` : 'none'}.`
                        : 'The handbook does not answer this question.'}
                </p>
                {problems.map((problem) => (
                    <p key={problem} className="text-danger">
                        {problem}
                    </p>
                ))}
            </div>
        </details>
    );
}

function findProblems({ isAnswerable, isFound, isCited, isCorrect, missingFacts }: EvaluationResult) {
    return [
        !isFound && 'The right page was not found.',
        isFound && !isCited && 'The right page is not named as the source.',
        missingFacts.length > 0 && `Missing in the answer: ${missingFacts.join(', ')}.`,
        !isCorrect &&
            missingFacts.length === 0 &&
            (isAnswerable
                ? 'It says the handbook does not answer this.'
                : 'It should have said that the handbook does not answer this.'),
    ].filter((problem) => problem !== false);
}
