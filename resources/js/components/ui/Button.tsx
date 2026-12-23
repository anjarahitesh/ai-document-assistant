import { cva, type VariantProps } from 'class-variance-authority';
import { LoaderCircle } from 'lucide-react';
import { Slot } from 'radix-ui';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/cn';

const buttonVariants = cva(
    'inline-flex shrink-0 items-center justify-center gap-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors disabled:pointer-events-none disabled:opacity-45 [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary: 'bg-ink text-canvas hover:bg-ink/85',
                outline: 'border border-line bg-surface hover:border-ink/40',
                ghost: 'hover:bg-ink/6',
                danger: 'bg-danger text-white hover:bg-danger/90',
            },
            size: { md: 'h-10 px-4', sm: 'h-8 px-3' },
        },
        defaultVariants: { variant: 'primary', size: 'md' },
    },
);

interface ButtonProps extends ComponentProps<'button'>, VariantProps<typeof buttonVariants> {
    /** Gives the button's look to its child, such as a link. */
    asChild?: boolean;
    isBusy?: boolean;
}

export function Button({ variant, size, asChild, isBusy, className, disabled, children, ...props }: ButtonProps) {
    const classes = cn(buttonVariants({ variant, size }), className);

    if (asChild) {
        return (
            <Slot.Root className={classes} {...props}>
                {children}
            </Slot.Root>
        );
    }

    return (
        <button type="button" className={classes} disabled={disabled || isBusy} {...props}>
            {isBusy && <LoaderCircle className="animate-spin" aria-hidden="true" />}
            {children}
        </button>
    );
}
