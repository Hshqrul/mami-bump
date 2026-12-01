import { Slot } from 'radix-ui';
import { cva, type VariantProps } from 'class-variance-authority';
import * as React from 'react';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    // min 44px touch target, tap-scale micro-interaction (disabled for reduced motion)
    'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-2xl text-base font-semibold transition-all duration-150 select-none active:scale-[0.97] motion-reduce:active:scale-100 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground shadow-soft hover:brightness-110',
                secondary: 'bg-secondary text-secondary-foreground hover:brightness-95',
                soft: 'bg-blush text-primary hover:brightness-95',
                outline: 'border-2 border-input bg-card text-foreground hover:bg-muted',
                ghost: 'text-foreground hover:bg-muted',
                destructive: 'bg-destructive text-destructive-foreground hover:brightness-110',
                link: 'text-primary underline-offset-4 hover:underline',
            },
            size: {
                default: 'h-12 px-6',
                sm: 'h-11 px-4 text-sm',
                lg: 'h-14 px-8 text-lg',
                icon: 'size-11',
            },
        },
        defaultVariants: { variant: 'default', size: 'default' },
    },
);

export interface ButtonProps
    extends React.ComponentProps<'button'>,
        VariantProps<typeof buttonVariants> {
    asChild?: boolean;
}

function Button({ className, variant, size, asChild = false, ...props }: ButtonProps) {
    const Comp = asChild ? Slot.Root : 'button';
    return <Comp className={cn(buttonVariants({ variant, size }), className)} {...props} />;
}

export { Button, buttonVariants };
