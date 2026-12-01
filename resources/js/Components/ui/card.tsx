import * as React from 'react';
import { cn } from '@/lib/utils';

export function Card({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            className={cn('rounded-2xl border border-border/60 bg-card p-5 text-card-foreground shadow-soft', className)}
            {...props}
        />
    );
}

export function CardTitle({ className, ...props }: React.ComponentProps<'h2'>) {
    return <h2 className={cn('text-lg font-bold leading-tight', className)} {...props} />;
}

export function CardDescription({ className, ...props }: React.ComponentProps<'p'>) {
    return <p className={cn('text-sm text-muted-foreground', className)} {...props} />;
}
