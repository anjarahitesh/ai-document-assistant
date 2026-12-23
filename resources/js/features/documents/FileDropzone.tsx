import { FileText, LoaderCircle } from 'lucide-react';
import { useState, type DragEvent } from 'react';
import { cn } from '@/lib/cn';

interface FileDropzoneProps {
    /** Set while the file is on its way. */
    busyFileName: string | null;
    onSelect: (file: File) => void;
}

export function FileDropzone({ busyFileName, onSelect }: FileDropzoneProps) {
    const [isDraggedOver, setIsDraggedOver] = useState(false);
    const isBusy = busyFileName !== null;

    const dropFile = (event: DragEvent) => {
        event.preventDefault();
        setIsDraggedOver(false);
        const file = event.dataTransfer.files[0];

        if (file && !isBusy) {
            onSelect(file);
        }
    };

    return (
        <label
            onDragOver={(event) => {
                event.preventDefault();
                setIsDraggedOver(true);
            }}
            onDragLeave={() => setIsDraggedOver(false)}
            onDrop={dropFile}
            className={cn(
                'flex min-h-64 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-ink/25 bg-surface p-8 text-center transition-colors hover:border-ink/60 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink',
                isDraggedOver && 'border-ink bg-lime/25',
                isBusy && 'pointer-events-none',
            )}
        >
            <span className="grid size-12 place-items-center rounded-xl bg-lime">
                {isBusy ? (
                    <LoaderCircle className="size-6 animate-spin" aria-hidden="true" />
                ) : (
                    <FileText className="size-6" aria-hidden="true" />
                )}
            </span>
            <span className="mt-5 text-lg font-medium" aria-live="polite">
                {isBusy ? `Uploading ${busyFileName}…` : 'Drop a PDF here, or choose one'}
            </span>
            <span className="mt-1 text-sm text-muted">Up to 10 MB and 150 pages, with text that can be selected</span>
            <input
                type="file"
                accept=".pdf,application/pdf"
                className="sr-only"
                disabled={isBusy}
                onChange={(event) => {
                    const file = event.target.files?.[0];
                    // Choosing the same file again has to count as a change.
                    event.target.value = '';

                    if (file) {
                        onSelect(file);
                    }
                }}
            />
        </label>
    );
}
