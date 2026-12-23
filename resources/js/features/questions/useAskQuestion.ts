import { useQueryClient } from '@tanstack/react-query';
import { useEffect, useRef, useState } from 'react';
import { streamEvents } from '@/api/client';
import { keys } from '@/api/queries';
import type { AnswerEvent, Question } from '@/api/types';

/** The question that is being answered now, or that could not be answered. */
export interface OpenQuestion {
    question: string;
    /** What the assistant looked for, in order. */
    searches: string[];
    answer: string;
    errorMessage: string | null;
}

const INTERRUPTED = 'The answer stopped halfway. Try again.';

export function useAskQuestion(documentId: string, onAnswered: (question: Question) => void) {
    const queryClient = useQueryClient();
    const [openQuestion, setOpenQuestion] = useState<OpenQuestion | null>(null);
    const abortController = useRef<AbortController | null>(null);

    // Leaving the page stops the answer, also on the server.
    useEffect(() => () => abortController.current?.abort(), []);

    const change = (update: (current: OpenQuestion) => Partial<OpenQuestion>) => {
        setOpenQuestion((current) => current && { ...current, ...update(current) });
    };

    const handleEvent = ({ name, data }: AnswerEvent) => {
        switch (name) {
            case 'searching':
                // Text before a search was not the answer yet.
                return change(({ searches }) => ({
                    answer: '',
                    searches: data.query ? [...searches, data.query] : searches,
                }));
            case 'delta':
                return change(({ answer }) => ({ answer: answer + data.text }));
            case 'failed':
                return change(() => ({ errorMessage: data.message }));
            case 'done':
                queryClient.setQueryData<Question[]>(keys.questions(documentId), (questions = []) => [
                    ...questions,
                    data,
                ]);
                setOpenQuestion(null);
                onAnswered(data);
        }
    };

    const ask = async (question: string) => {
        const { signal } = (abortController.current = new AbortController());
        let isFinished = false;
        setOpenQuestion({ question, searches: [], answer: '', errorMessage: null });

        try {
            for await (const event of streamEvents<AnswerEvent>(
                `documents/${documentId}/questions`,
                { question },
                signal,
            )) {
                isFinished = event.name === 'done' || event.name === 'failed';
                handleEvent(event);
            }

            if (!isFinished) {
                throw new Error(INTERRUPTED);
            }
        } catch (error) {
            if (!signal.aborted) {
                change(() => ({ errorMessage: error instanceof Error ? error.message : INTERRUPTED }));
            }
        }
    };

    return { ask, openQuestion, isAnswering: openQuestion !== null && openQuestion.errorMessage === null };
}
