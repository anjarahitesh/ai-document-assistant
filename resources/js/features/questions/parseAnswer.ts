import type { Box, Citation } from '@/api/types';

/** A place in the document that supports a statement. */
export interface Source {
    pageNumber: number;
    boxes: Box[];
}

export type AnswerPart = string | Source;

export interface AnswerBlock {
    isList: boolean;
    lines: AnswerPart[][];
}

const NOT_IN_DOCUMENT = '[none]';

export function isNotInDocument(answer: string) {
    return answer.trimStart().startsWith(NOT_IN_DOCUMENT);
}

/** Turns an answer into paragraphs and lists, with the sources in place of the markers. */
export function parseAnswer(answer: string, citations: Citation[]): AnswerBlock[] {
    const blocks: AnswerBlock[] = [];
    const lines = answer
        .replace(NOT_IN_DOCUMENT, '')
        // While the answer is written, a marker can be there by half.
        .replace(/\s?\[\w*$/, '')
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);

    for (const line of lines) {
        const isList = /^[-•]\s/.test(line);
        const parts = parseLine(isList ? line.slice(2) : line, citations);
        const previousBlock = blocks.at(-1);

        if (isList && previousBlock?.isList) {
            previousBlock.lines.push(parts);
        } else {
            blocks.push({ isList, lines: [parts] });
        }
    }

    return blocks;
}

function parseLine(line: string, citations: Citation[]): AnswerPart[] {
    // Markers that stand together ("[1][3]") are one group.
    return line
        .split(/((?:\s?\[\d+])+)/)
        .flatMap<AnswerPart>((text, index) => (index % 2 === 0 ? [text] : findSources(text, citations)))
        .filter((part) => part !== '');
}

/** One source per page. A marker without a citation is left out: there is nothing to show for it. */
function findSources(markers: string, citations: Citation[]): Source[] {
    const boxesByPage = new Map<number, Box[]>();

    for (const [, number] of markers.matchAll(/\[(\d+)]/g)) {
        const citation = citations.find((candidate) => candidate.number === Number(number));

        if (citation) {
            boxesByPage.set(citation.pageNumber, [...(boxesByPage.get(citation.pageNumber) ?? []), ...citation.boxes]);
        }
    }

    return [...boxesByPage].map(([pageNumber, boxes]) => ({ pageNumber, boxes }));
}
