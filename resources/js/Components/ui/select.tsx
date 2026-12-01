import * as React from 'react';
import { cn } from '@/lib/utils';

/** Native select (best mobile UX: opens the OS picker), styled like Input. */
export function Select({ className, children, ...props }: React.ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                'block h-12 w-full rounded-2xl border-2 border-input bg-card px-4 text-base text-foreground focus:border-ring focus:outline-none focus:ring-2 focus:ring-ring/30 aria-invalid:border-destructive',
                className,
            )}
            {...props}
        >
            {children}
        </select>
    );
}
