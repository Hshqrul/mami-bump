import { cva, type VariantProps } from 'class-variance-authority';
import * as React from 'react';
import { cn } from '@/lib/utils';

const badgeVariants = cva('inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold', {
    variants: {
        variant: {
            blush: 'bg-blush text-primary',
            lavender: 'bg-secondary text-secondary-foreground',
            peach: 'bg-accent text-accent-foreground',
            success: 'bg-success text-success-foreground',
            warning: 'bg-warning text-warning-foreground',
            muted: 'bg-muted text-muted-foreground',
        },
    },
    defaultVariants: { variant: 'blush' },
});

export function Badge({
    className,
    variant,
    ...props
}: React.ComponentProps<'span'> & VariantProps<typeof badgeVariants>) {
    return <span className={cn(badgeVariants({ variant }), className)} {...props} />;
}
