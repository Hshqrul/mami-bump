import * as React from 'react';
import { cn } from '@/lib/utils';

export function Label({ className, ...props }: React.ComponentProps<'label'>) {
    return <label className={cn('mb-1.5 block text-sm font-semibold text-foreground', className)} {...props} />;
}

export function FieldError({ message, id }: { message?: string; id?: string }) {
    if (!message) return null;
    return (
        <p id={id} role="alert" className="mt-1.5 text-sm font-medium text-destructive">
            {message}
        </p>
    );
}
