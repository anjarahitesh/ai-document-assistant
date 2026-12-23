import type { ComponentProps } from 'react';
import { cn } from '@/lib/cn';
import { fieldClasses } from './fieldClasses';

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return <input className={cn(fieldClasses, className)} {...props} />;
}
