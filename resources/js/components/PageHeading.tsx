import { useEffect, useRef, type ReactNode } from 'react';

interface PageHeadingProps {
    title: string;
    children?: ReactNode;
}

/** Names the browser tab and takes the focus, so a screen reader announces the new screen. */
export function PageHeading({ title, children }: PageHeadingProps) {
    const headingRef = useRef<HTMLHeadingElement>(null);

    useEffect(() => {
        document.title = `${title} · Document Assistant`;
        headingRef.current?.focus({ preventScroll: true });
        window.scrollTo(0, 0);
    }, [title]);

    return (
        <header>
            <h1
                ref={headingRef}
                tabIndex={-1}
                className="text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
            >
                {title}
            </h1>
            {children && <p className="mt-3 max-w-2xl text-pretty text-muted">{children}</p>}
        </header>
    );
}
