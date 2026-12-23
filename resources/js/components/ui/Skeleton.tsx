import { cn } from '@/lib/cn';

/** Grey lines in place of content that is on its way. */
export function Skeleton({ lines = 4, className }: { lines?: number; className?: string }) {
    return (
        <div role="status" className={cn('space-y-3', className)}>
            <span className="sr-only">Loading…</span>
            {Array.from({ length: lines }, (_, index) => (
                <div key={index} className="h-11 animate-pulse rounded-lg bg-ink/6" />
            ))}
        </div>
    );
}
