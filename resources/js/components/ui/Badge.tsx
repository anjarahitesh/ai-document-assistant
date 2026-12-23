import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/cn';

const badgeVariants = cva(
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
    {
        variants: {
            tone: {
                neutral: 'bg-ink/7 text-muted',
                good: 'bg-good-soft text-good',
                danger: 'bg-danger-soft text-danger',
            },
        },
        defaultVariants: { tone: 'neutral' },
    },
);

export function Badge({ tone, className, ...props }: ComponentProps<'span'> & VariantProps<typeof badgeVariants>) {
    return <span className={cn(badgeVariants({ tone }), className)} {...props} />;
}
