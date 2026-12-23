import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { request } from './client';
import type { PdfDocument, QualityReport, Question } from './types';

const PROGRESS_INTERVAL = 1000;

export const keys = {
    documents: ['documents'],
    document: (documentId: string) => ['document', documentId],
    questions: (documentId: string) => ['questions', documentId],
    qualityReport: ['quality-report'],
};

/** Asks again while a document is being prepared. */
export function useDocuments() {
    return useQuery({
        queryKey: keys.documents,
        queryFn: () => request<{ data: PdfDocument[] }>('GET', 'documents').then(({ data }) => data),
        refetchInterval: ({ state }) =>
            state.data?.some(({ status }) => status === 'preparing') ? PROGRESS_INTERVAL : false,
    });
}

export function useDocument(documentId: string) {
    return useQuery({
        queryKey: keys.document(documentId),
        queryFn: () => request<{ data: PdfDocument }>('GET', `documents/${documentId}`).then(({ data }) => data),
        refetchInterval: ({ state }) => (state.data?.status === 'preparing' ? PROGRESS_INTERVAL : false),
    });
}

export function useAddDocument() {
    const queryClient = useQueryClient();

    return useMutation({
        /** Without a file, the sample handbook is added. */
        mutationFn: (file: File | null) => {
            const form = new FormData();

            if (file) {
                form.append('file', file);
            }

            return request<{ data: PdfDocument }>('POST', file ? 'documents' : 'sample-document', form).then(
                ({ data }) => data,
            );
        },
        onSuccess: (document) => {
            queryClient.setQueryData(keys.document(document.id), document);

            return queryClient.invalidateQueries({ queryKey: keys.documents });
        },
    });
}

export function useDeleteDocument() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (documentId: string) => request('DELETE', `documents/${documentId}`),
        onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.documents }),
    });
}

export function useQuestions(documentId: string) {
    return useQuery({
        queryKey: keys.questions(documentId),
        queryFn: () =>
            request<{ data: Question[] }>('GET', `documents/${documentId}/questions`).then(({ data }) => data),
        // Every new answer is added here as it arrives.
        staleTime: Infinity,
    });
}

export function useQualityReport() {
    return useQuery({
        queryKey: keys.qualityReport,
        queryFn: () => request<{ data: QualityReport | null }>('GET', 'quality-report').then(({ data }) => data),
        staleTime: Infinity,
    });
}
