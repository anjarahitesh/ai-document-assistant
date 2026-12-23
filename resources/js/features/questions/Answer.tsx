import { FileSearch, FileX2, TriangleAlert } from 'lucide-react';
import type { Citation } from '@/api/types';
import { isNotInDocument, parseAnswer, type AnswerPart, type Source } from './parseAnswer';

interface AnswerProps {
    answer: string;
    citations: Citation[];
    /** The sources are known when the answer is complete. */
    isComplete: boolean;
    onOpenSource: (source: Source) => void;
}

export function Answer({ answer, citations, isComplete, onOpenSource }: AnswerProps) {
    const isMissing = isNotInDocument(answer);

    const renderLine = (parts: AnswerPart[]) =>
        parts.map((part, index) =>
            typeof part === 'string' ? (
                part
            ) : (
                <button
                    key={index}
                    type="button"
                    onClick={() => onOpenSource(part)}
                    className="mx-1 inline-flex items-center gap-1 rounded-md bg-lime px-1.5 py-0.5 align-baseline text-xs font-medium whitespace-nowrap hover:bg-lime/70"
                >
                    <FileSearch className="size-3" aria-hidden="true" />
                    <span>
                        <span className="sr-only">Show the source on </span>
                        page {part.pageNumber}
                    </span>
                </button>
            ),
        );

    return (
        <div className="space-y-3 text-pretty">
            {isMissing && (
                <p className="flex items-center gap-1.5 text-sm font-medium text-muted">
                    <FileX2 className="size-4" aria-hidden="true" />
                    Not in this document
                </p>
            )}
            {parseAnswer(answer, citations).map(({ isList, lines }, index) =>
                isList ? (
                    <ul key={index} className="list-disc space-y-1.5 pl-5">
                        {lines.map((line, lineIndex) => (
                            <li key={lineIndex}>{renderLine(line)}</li>
                        ))}
                    </ul>
                ) : (
                    lines.map((line) => <p key={index}>{renderLine(line)}</p>)
                ),
            )}
            {isComplete && !isMissing && citations.length === 0 && (
                <p className="flex items-start gap-1.5 text-sm text-danger">
                    <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    This answer names no source. Check it in the document before you use it.
                </p>
            )}
        </div>
    );
}
