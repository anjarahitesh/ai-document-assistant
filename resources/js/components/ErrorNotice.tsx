import { CircleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';
import { Button } from './ui/Button';

interface ErrorNoticeProps {
    children: ReactNode;
    onRetry?: () => void;
    className?: string;
}

export function ErrorNotice({ children, onRetry, className }: ErrorNoticeProps) {
    return (
        <div
            role="alert"
            className={cn('flex items-center gap-3 rounded-xl bg-danger-soft px-4 py-3 text-sm text-danger', className)}
        >
            <CircleAlert className="size-4 shrink-0" aria-hidden="true" />
            <p className="min-w-0 flex-1">{children}</p>
            {onRetry && (
                <Button variant="outline" size="sm" onClick={onRetry} className="text-ink">
                    Try again
                </Button>
            )}
        </div>
    );
}
