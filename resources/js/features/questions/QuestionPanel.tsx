import { LoaderCircle } from 'lucide-react';
import { useEffect, useRef, type ReactNode } from 'react';
import { useQuestions } from '@/api/queries';
import type { PdfDocument, Question } from '@/api/types';
import { ErrorNotice } from '@/components/ErrorNotice';
import { Button } from '@/components/ui/Button';
import { Skeleton } from '@/components/ui/Skeleton';
import { Answer } from './Answer';
import type { Source } from './parseAnswer';
import { QuestionForm } from './QuestionForm';
import { useAskQuestion } from './useAskQuestion';

const SAMPLE_SUGGESTIONS = [
    'How many days of leave do I get per year?',
    'I left my work phone on the train. What do I do?',
    'How often can I work from home?',
    'Can I bring my dog to the office?',
];

const SUGGESTIONS = ['What is this document about?', 'Which dates and deadlines does it name?'];

/** Closer to the end than this, the conversation follows the answer that is being written. */
const FOLLOW_DISTANCE = 120;

interface QuestionPanelProps {
    document: PdfDocument;
    onAnswered: (question: Question) => void;
    onOpenSource: (source: Source) => void;
}

export function QuestionPanel({ document, onAnswered, onOpenSource }: QuestionPanelProps) {
    const { data: questions, error, refetch } = useQuestions(document.id);
    const { ask, openQuestion, isAnswering } = useAskQuestion(document.id, onAnswered);
    const scrollRef = useRef<HTMLDivElement>(null);
    const isEmpty = questions?.length === 0 && !openQuestion;

    useEffect(() => {
        const element = scrollRef.current;

        if (element && element.scrollHeight - element.scrollTop - element.clientHeight < FOLLOW_DISTANCE) {
            element.scrollTop = element.scrollHeight;
        }
    }, [questions, openQuestion]);

    const askAndShow = (question: string) => {
        void ask(question);
        // After the question has been drawn.
        requestAnimationFrame(() => scrollRef.current?.scrollTo({ top: scrollRef.current.scrollHeight }));
    };

    return (
        <>
            {/* Focusable, so the keyboard can scroll it. */}
            <div
                ref={scrollRef}
                tabIndex={0}
                role="region"
                aria-label="Questions and answers"
                className="min-h-0 flex-1 overflow-y-auto px-4 py-6 -outline-offset-2 sm:px-6"
            >
                {error && <ErrorNotice onRetry={() => void refetch()}>{error.message}</ErrorNotice>}
                {!questions && !error && <Skeleton lines={3} />}

                {isEmpty && (
                    <div>
                        <h2 className="text-lg font-semibold tracking-tight">What do you want to know?</h2>
                        <ul className="mt-4 flex flex-col items-start gap-2">
                            {(document.isSample ? SAMPLE_SUGGESTIONS : SUGGESTIONS).map((suggestion) => (
                                <li key={suggestion}>
                                    <Button
                                        variant="outline"
                                        className="h-auto min-h-10 py-2 text-left whitespace-normal"
                                        onClick={() => askAndShow(suggestion)}
                                    >
                                        {suggestion}
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

                <ol className="space-y-8">
                    {questions?.map(({ id, question, answer, citations }) => (
                        <QuestionItem key={id} question={question}>
                            <Answer answer={answer} citations={citations} isComplete onOpenSource={onOpenSource} />
                        </QuestionItem>
                    ))}
                    {openQuestion && (
                        <QuestionItem question={openQuestion.question}>
                            {openQuestion.answer && !openQuestion.errorMessage && (
                                <Answer
                                    answer={openQuestion.answer}
                                    citations={[]}
                                    isComplete={false}
                                    onOpenSource={onOpenSource}
                                />
                            )}
                            {isAnswering && !openQuestion.answer && (
                                <p className="flex items-start gap-2 text-sm text-muted">
                                    <LoaderCircle className="mt-0.5 size-4 shrink-0 animate-spin" aria-hidden="true" />
                                    {openQuestion.searches.length > 0
                                        ? `Looking for “${openQuestion.searches.at(-1)}”`
                                        : 'Reading the question'}
                                </p>
                            )}
                            {openQuestion.errorMessage && (
                                <ErrorNotice onRetry={() => askAndShow(openQuestion.question)}>
                                    {openQuestion.errorMessage}
                                </ErrorNotice>
                            )}
                        </QuestionItem>
                    )}
                </ol>
                {/* Word by word would be unbearable to listen to; a screen reader hears when it is ready. */}
                <p role="status" className="sr-only">
                    {isAnswering ? 'Answering…' : questions?.length ? 'The answer is ready.' : ''}
                </p>
            </div>
            {questions && <QuestionForm isDisabled={isAnswering} onAsk={askAndShow} />}
        </>
    );
}

function QuestionItem({ question, children }: { question: string; children: ReactNode }) {
    return (
        <li>
            <h2 className="ml-auto w-fit max-w-[85%] rounded-2xl rounded-br-md bg-ink px-4 py-2.5 wrap-anywhere text-canvas">
                {question}
            </h2>
            <div className="mt-4">{children}</div>
        </li>
    );
}
