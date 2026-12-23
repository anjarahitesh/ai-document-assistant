export type DocumentStatus = 'preparing' | 'ready' | 'failed';

export interface PdfDocument {
    id: string;
    name: string;
    isSample: boolean;
    status: DocumentStatus;
    failureReason: string | null;
    pageCount: number | null;
    createdAt: string;
}

/** Left, top, width and height as shares of the page (0–1). */
export type Box = [number, number, number, number];

export interface Citation {
    number: number;
    pageNumber: number;
    text: string;
    boxes: Box[];
}

export interface Question {
    id: number;
    question: string;
    /** With markers such as [1] that refer to a citation, or [none] at the start. */
    answer: string;
    citations: Citation[];
}

/** What the server tells while it answers. */
export type AnswerEvent =
    | { name: 'searching'; data: { query: string | null } }
    | { name: 'delta'; data: { text: string } }
    | { name: 'done'; data: Question }
    | { name: 'failed'; data: { message: string } };

export interface EvaluationResult {
    question: string;
    answer: string;
    isAnswerable: boolean;
    expectedPages: number[];
    citedPages: number[];
    missingFacts: string[];
    isFound: boolean;
    isCited: boolean;
    isCorrect: boolean;
    seconds: number;
}

export interface QualityReport {
    createdAt: string;
    documentName: string;
    model: string;
    summary: {
        answerable: number;
        found: number;
        cited: number;
        correct: number;
        unanswerable: number;
        declined: number;
        averageSeconds: number;
    };
    results: EvaluationResult[];
}
