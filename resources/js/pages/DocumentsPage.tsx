import { useNavigate } from 'react-router';
import { useAddDocument } from '@/api/queries';
import { ErrorNotice } from '@/components/ErrorNotice';
import { PageHeading } from '@/components/PageHeading';
import { Button } from '@/components/ui/Button';
import { DocumentList } from '@/features/documents/DocumentList';
import { FileDropzone } from '@/features/documents/FileDropzone';

export function DocumentsPage() {
    const navigate = useNavigate();
    const addDocument = useAddDocument();
    const isAddingSample = addDocument.isPending && addDocument.variables === null;

    const add = (file: File | null) => {
        addDocument.mutate(file, { onSuccess: ({ id }) => navigate(`/documents/${id}`) });
    };

    return (
        <>
            <PageHeading title="Ask your PDF a question">
                You get an answer from the document itself, with the page it comes from. When the document does not say
                it, the answer says so too.
            </PageHeading>

            <div className="mt-8">
                <FileDropzone
                    busyFileName={addDocument.isPending ? (addDocument.variables?.name ?? null) : null}
                    onSelect={add}
                />
                {addDocument.error && <ErrorNotice className="mt-4">{addDocument.error.message}</ErrorNotice>}
            </div>

            <div className="mt-5 flex flex-wrap items-center justify-between gap-x-8 gap-y-4">
                <p className="max-w-xl text-sm text-muted">
                    No document at hand? Use the staff handbook of an invented company, 13 pages.
                </p>
                <Button
                    variant="outline"
                    disabled={addDocument.isPending}
                    isBusy={isAddingSample}
                    onClick={() => add(null)}
                >
                    Try the sample handbook
                </Button>
            </div>

            <DocumentList />
        </>
    );
}
