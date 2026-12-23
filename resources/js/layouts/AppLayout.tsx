import { Link, Outlet, useLocation } from 'react-router';
import { cn } from '@/lib/cn';

const LINKS = [
    { to: '/', label: 'Documents', section: /^\/($|documents\/)/ },
    { to: '/quality', label: 'Quality', section: /^\/quality$/ },
];

interface AppLayoutProps {
    /** The page fills the window and scrolls inside its own panes. */
    isFullScreen?: boolean;
}

export function AppLayout({ isFullScreen = false }: AppLayoutProps) {
    const { pathname } = useLocation();
    const width = isFullScreen ? 'max-w-none' : 'max-w-5xl';

    return (
        <div className={cn('flex flex-col', isFullScreen ? 'h-dvh' : 'min-h-dvh')}>
            <a
                href="#content"
                className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-3 focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-canvas"
            >
                Skip to content
            </a>
            <header className="border-b border-line">
                <div className={cn('mx-auto flex h-16 items-center justify-between gap-4 px-4 sm:px-6', width)}>
                    <Link to="/" className="flex items-center gap-2.5 font-semibold tracking-tight">
                        <img src="/favicon.svg" alt="" className="size-7" />
                        <span>
                            <span className="max-sm:sr-only">Document </span>Assistant
                        </span>
                    </Link>
                    <nav aria-label="Main" className="flex gap-1">
                        {LINKS.map(({ to, label, section }) => {
                            const isActive = section.test(pathname);

                            return (
                                <Link
                                    key={to}
                                    to={to}
                                    aria-current={isActive ? (pathname === to ? 'page' : 'true') : undefined}
                                    className={cn(
                                        'rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                        isActive ? 'bg-ink/7' : 'text-muted hover:text-ink',
                                    )}
                                >
                                    {label}
                                </Link>
                            );
                        })}
                    </nav>
                </div>
            </header>
            <main
                id="content"
                className={cn(
                    'w-full flex-1',
                    isFullScreen ? 'min-h-0' : 'mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14',
                )}
            >
                <Outlet />
            </main>
            {!isFullScreen && (
                <footer className="mx-auto w-full max-w-5xl px-4 pb-8 text-xs text-muted sm:px-6">
                    A demo. Your documents are visible only in this browser. Their text is sent to OpenAI to answer your
                    questions, so do not upload anything confidential.
                </footer>
            )}
        </div>
    );
}
