import { Trash2 } from 'lucide-react';
import { Link } from 'react-router';
import { useDeleteDocument, useDocuments } from '@/api/queries';
import type { DocumentStatus, PdfDocument } from '@/api/types';
import { ErrorNotice } from '@/components/ErrorNotice';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { formatCount, formatDateTime } from '@/lib/format';

const STATUS: Record<DocumentStatus, { label: string; tone: 'neutral' | 'good' | 'danger' }> = {
    preparing: { label: 'Preparing', tone: 'neutral' },
    ready: { label: 'Ready', tone: 'good' },
    failed: { label: 'Failed', tone: 'danger' },
};

/** Nothing to show = no section. */
export function DocumentList() {
    const { data: documents, error, refetch } = useDocuments();
    const deleteDocument = useDeleteDocument();

    if (error) {
        return (
            <ErrorNotice className="mt-12" onRetry={() => void refetch()}>
                {error.message}
            </ErrorNotice>
        );
    }

    if (!documents?.length) {
        return null;
    }

    return (
        <section aria-labelledby="your-documents" className="mt-12">
            <h2 id="your-documents" className="font-semibold tracking-tight">
                Your documents
            </h2>
            {deleteDocument.error && <ErrorNotice className="mt-3">{deleteDocument.error.message}</ErrorNotice>}
            <Card className="mt-3">
                <ul className="divide-y divide-line">
                    {documents.map((document) => (
                        <li key={document.id} className="flex items-center gap-2 pr-2">
                            <Link
                                to={`/documents/${document.id}`}
                                className="flex min-w-0 flex-1 items-center gap-4 px-4 py-3 text-sm hover:bg-ink/3"
                            >
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate font-medium">{document.name}</span>
                                    <span className="text-muted">{describe(document)}</span>
                                </span>
                                <Badge tone={STATUS[document.status].tone}>{STATUS[document.status].label}</Badge>
                            </Link>
                            <ConfirmDialog
                                trigger={
                                    <Button variant="ghost" size="sm" aria-label={`Delete ${document.name}`}>
                                        <Trash2 aria-hidden="true" />
                                    </Button>
                                }
                                title="Delete this document?"
                                description="The file, your questions and the answers are removed. This cannot be undone."
                                confirmLabel="Delete"
                                onConfirm={() => deleteDocument.mutate(document.id)}
                            />
                        </li>
                    ))}
                </ul>
            </Card>
        </section>
    );
}

function describe({ pageCount, createdAt, failureReason }: PdfDocument) {
    return (
        failureReason ??
        [pageCount && formatCount(pageCount, 'page'), formatDateTime(createdAt)].filter(Boolean).join(' · ')
    );
}
