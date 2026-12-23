import { ArrowLeft, LoaderCircle } from 'lucide-react';
import { lazy, Suspense, useState } from 'react';
import { Link, useParams } from 'react-router';
import { useDocument } from '@/api/queries';
import type { Box, PdfDocument } from '@/api/types';
import { ErrorNotice } from '@/components/ErrorNotice';
import { PageHeading } from '@/components/PageHeading';
import { Button } from '@/components/ui/Button';
import { Skeleton } from '@/components/ui/Skeleton';
import type { Source } from '@/features/questions/parseAnswer';
import { QuestionPanel } from '@/features/questions/QuestionPanel';
import { cn } from '@/lib/cn';

// PDF.js is large and only this page needs it.
const PdfViewer = lazy(() => import('@/features/viewer/PdfViewer'));

type Pane = 'questions' | 'document';

const PANES: { pane: Pane; label: string }[] = [
    { pane: 'questions', label: 'Questions' },
    { pane: 'document', label: 'Document' },
];

const NO_HIGHLIGHTS: Box[] = [];

export function DocumentPage() {
    const { documentId = '' } = useParams();
    const { data: document, error, refetch } = useDocument(documentId);

    if (document) {
        return <DocumentWorkspace key={document.id} document={document} />;
    }

    return (
        <div className="mx-auto max-w-5xl px-4 py-10 sm:px-6">
            {error ? (
                <>
                    <PageHeading title="This document cannot be opened" />
                    <ErrorNotice className="mt-6" onRetry={() => void refetch()}>
                        {error.message}
                    </ErrorNotice>
                    <Button asChild className="mt-6">
                        <Link to="/">Go to your documents</Link>
                    </Button>
                </>
            ) : (
                <Skeleton />
            )}
        </div>
    );
}

function DocumentWorkspace({ document }: { document: PdfDocument }) {
    /** On a phone there is room for one pane. */
    const [visiblePane, setVisiblePane] = useState<Pane>('questions');
    const [pageNumber, setPageNumber] = useState(1);
    const [source, setSource] = useState<Source | null>(null);

    const showSource = (nextSource: Source) => {
        setSource(nextSource);
        setPageNumber(nextSource.pageNumber);
    };

    return (
        <div className="grid h-full grid-rows-[auto_auto_minmax(0,1fr)] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:grid-rows-[auto_minmax(0,1fr)]">
            <DocumentHeader name={document.name} />
            <div role="group" aria-label="Show" className="flex gap-1 border-b border-line p-2 lg:hidden">
                {PANES.map(({ pane, label }) => (
                    <button
                        key={pane}
                        type="button"
                        aria-pressed={visiblePane === pane}
                        onClick={() => setVisiblePane(pane)}
                        className={cn(
                            'h-9 flex-1 rounded-lg text-sm font-medium transition-colors',
                            visiblePane === pane ? 'bg-ink text-canvas' : 'text-muted hover:text-ink',
                        )}
                    >
                        {label}
                    </button>
                ))}
            </div>

            <section className={cn('flex min-h-0 flex-col', visiblePane !== 'questions' && 'max-lg:hidden')}>
                {document.status === 'ready' ? (
                    <QuestionPanel
                        document={document}
                        onAnswered={({ citations: [firstCitation] }) => firstCitation && showSource(firstCitation)}
                        onOpenSource={(nextSource) => {
                            showSource(nextSource);
                            setVisiblePane('document');
                        }}
                    />
                ) : (
                    <DocumentState document={document} />
                )}
            </section>

            <section
                className={cn(
                    'flex min-h-0 flex-col border-line lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:border-l',
                    visiblePane !== 'document' && 'max-lg:hidden',
                )}
            >
                <Suspense fallback={<Skeleton lines={8} className="p-5" />}>
                    <PdfViewer
                        fileUrl={`/api/documents/${document.id}/file`}
                        pageNumber={pageNumber}
                        highlights={source?.pageNumber === pageNumber ? source.boxes : NO_HIGHLIGHTS}
                        onPageChange={setPageNumber}
                    />
                </Suspense>
            </section>
        </div>
    );
}

function DocumentHeader({ name }: { name: string }) {
    return (
        <div className="flex h-12 shrink-0 items-center gap-1 border-b border-line px-2 sm:px-4">
            <Button asChild variant="ghost" size="sm">
                <Link to="/" aria-label="All documents">
                    <ArrowLeft aria-hidden="true" />
                </Link>
            </Button>
            <h1 className="truncate text-sm font-medium">
                <title>{`${name} · Document Assistant`}</title>
                {name}
            </h1>
        </div>
    );
}

/** In place of the questions while the document is not ready. */
function DocumentState({ document }: { document: PdfDocument }) {
    if (document.status === 'failed') {
        return (
            <div className="p-4 sm:p-6">
                <ErrorNotice>{document.failureReason}</ErrorNotice>
                <Button asChild className="mt-4">
                    <Link to="/">Choose another document</Link>
                </Button>
            </div>
        );
    }

    return (
        <p role="status" className="flex items-start gap-3 p-4 text-muted sm:p-6">
            <LoaderCircle className="mt-1 size-4 shrink-0 animate-spin" aria-hidden="true" />
            The document is being read. A short one takes a few seconds, a long one up to a minute.
        </p>
    );
}
