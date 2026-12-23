import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Document, Page, pdfjs } from 'react-pdf';
import 'react-pdf/dist/Page/TextLayer.css';
import type { Box } from '@/api/types';
import { ErrorNotice } from '@/components/ErrorNotice';
import { Button } from '@/components/ui/Button';
import { Skeleton } from '@/components/ui/Skeleton';

pdfjs.GlobalWorkerOptions.workerSrc = new URL('pdfjs-dist/build/pdf.worker.min.mjs', import.meta.url).toString();

const MAX_PAGE_WIDTH = 900;

interface PdfViewerProps {
    fileUrl: string;
    pageNumber: number;
    /** Lines to mark on this page. */
    highlights: Box[];
    onPageChange: (pageNumber: number) => void;
}

/** Shows one page at a time, so a long document opens as fast as a short one. */
export default function PdfViewer({ fileUrl, pageNumber, highlights, onPageChange }: PdfViewerProps) {
    const scrollRef = useRef<HTMLDivElement>(null);
    const [availableWidth, setAvailableWidth] = useState(0);
    const [pageCount, setPageCount] = useState<number | null>(null);
    /** Marks on a page that is still white would look like a mistake. */
    const [drawnPageNumber, setDrawnPageNumber] = useState<number | null>(null);

    useEffect(() => {
        const element = scrollRef.current;

        if (!element) {
            return;
        }

        // The width inside the padding. It is 0 while the pane is hidden on a phone.
        const observer = new ResizeObserver(([entry]) => setAvailableWidth(Math.floor(entry?.contentRect.width ?? 0)));
        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    const showPage = (nextPageNumber: number) => {
        scrollRef.current?.scrollTo({ top: 0 });
        onPageChange(nextPageNumber);
    };

    return (
        <>
            <div className="flex h-12 shrink-0 items-center justify-center gap-2 border-b border-line text-sm">
                <Button
                    variant="ghost"
                    size="sm"
                    aria-label="Previous page"
                    disabled={pageNumber <= 1}
                    onClick={() => showPage(pageNumber - 1)}
                >
                    <ChevronLeft aria-hidden="true" />
                </Button>
                <p aria-live="polite" className="min-w-28 text-center tabular-nums">
                    Page {pageNumber}
                    {pageCount && ` of ${pageCount}`}
                </p>
                <Button
                    variant="ghost"
                    size="sm"
                    aria-label="Next page"
                    disabled={!pageCount || pageNumber >= pageCount}
                    onClick={() => showPage(pageNumber + 1)}
                >
                    <ChevronRight aria-hidden="true" />
                </Button>
            </div>
            {/* Focusable, so the keyboard can scroll it. */}
            <div
                ref={scrollRef}
                tabIndex={0}
                role="region"
                aria-label="Document"
                className="min-h-0 flex-1 overflow-y-scroll bg-ink/6 p-3 -outline-offset-2 sm:p-5"
            >
                <Document
                    file={fileUrl}
                    onLoadSuccess={({ numPages }) => setPageCount(numPages)}
                    loading={<Skeleton lines={8} />}
                    error={<ErrorNotice>The document could not be shown. Reload the page to try again.</ErrorNotice>}
                >
                    {availableWidth > 0 && (
                        <Page
                            pageNumber={pageNumber}
                            width={Math.min(availableWidth, MAX_PAGE_WIDTH)}
                            renderAnnotationLayer={false}
                            onRenderSuccess={() => setDrawnPageNumber(pageNumber)}
                            loading={<Skeleton lines={8} />}
                            className="relative mx-auto w-fit shadow-sm"
                        >
                            {drawnPageNumber === pageNumber && <Highlights boxes={highlights} />}
                        </Page>
                    )}
                </Document>
            </div>
        </>
    );
}

function Highlights({ boxes }: { boxes: Box[] }) {
    const firstRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        // The braces matter: Chrome returns a promise here, and React would take it for a clean-up function.
        void firstRef.current?.scrollIntoView({ block: 'center' });
    }, [boxes]);

    return boxes.map(([left, top, width, height], index) => (
        <div
            key={index}
            ref={index === 0 ? firstRef : undefined}
            data-testid="highlight"
            aria-hidden="true"
            className="pointer-events-none absolute z-10 rounded-sm bg-lime/60 mix-blend-multiply"
            style={{
                // A little larger than the letters.
                left: `calc(${left * 100}% - 3px)`,
                top: `calc(${top * 100}% - 2px)`,
                width: `calc(${width * 100}% + 6px)`,
                height: `calc(${height * 100}% + 4px)`,
            }}
        />
    ));
}
