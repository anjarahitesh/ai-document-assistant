import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Route, Routes } from 'react-router';
import { ApiError } from './api/client';
import { AppLayout } from './layouts/AppLayout';
import { DocumentPage } from './pages/DocumentPage';
import { DocumentsPage } from './pages/DocumentsPage';
import { NotFoundPage } from './pages/NotFoundPage';
import { QualityPage } from './pages/QualityPage';

const queryClient = new QueryClient({
    defaultOptions: {
        queries: {
            // A refusal (4xx) stays a refusal; only connection and server problems are worth another try.
            retry: (failureCount, error) =>
                failureCount < 2 && !(error instanceof ApiError && error.status >= 400 && error.status < 500),
        },
    },
});

const root = document.getElementById('root');

if (!root) {
    throw new Error('The page has no #root element.');
}

createRoot(root).render(
    <StrictMode>
        <QueryClientProvider client={queryClient}>
            <BrowserRouter>
                <Routes>
                    <Route element={<AppLayout />}>
                        <Route index element={<DocumentsPage />} />
                        <Route path="quality" element={<QualityPage />} />
                        <Route path="*" element={<NotFoundPage />} />
                    </Route>
                    <Route element={<AppLayout isFullScreen />}>
                        <Route path="documents/:documentId" element={<DocumentPage />} />
                    </Route>
                </Routes>
            </BrowserRouter>
        </QueryClientProvider>
    </StrictMode>,
);
