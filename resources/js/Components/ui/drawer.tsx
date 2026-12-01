import * as React from 'react';
import { Drawer as DrawerPrimitive } from 'vaul';
import { cn } from '@/lib/utils';

/**
 * Bottom sheet (shadcn "Drawer", built on vaul). Used instead of modals on mobile.
 */
export const Drawer = DrawerPrimitive.Root;
export const DrawerTrigger = DrawerPrimitive.Trigger;
export const DrawerClose = DrawerPrimitive.Close;

export function DrawerContent({
    className,
    children,
    ...props
}: React.ComponentProps<typeof DrawerPrimitive.Content>) {
    return (
        <DrawerPrimitive.Portal>
            <DrawerPrimitive.Overlay className="fixed inset-0 z-50 bg-black/45" />
            <DrawerPrimitive.Content
                className={cn(
                    'fixed inset-x-0 bottom-0 z-50 mx-auto flex max-h-[92dvh] w-full max-w-xl flex-col rounded-t-3xl border border-border bg-card text-card-foreground shadow-2xl outline-none',
                    className,
                )}
                {...props}
            >
                <div className="mx-auto mt-3 h-1.5 w-12 shrink-0 rounded-full bg-muted-foreground/30" aria-hidden="true" />
                <div className="overflow-y-auto px-5 pb-[calc(1.5rem+var(--safe-bottom))] pt-4">{children}</div>
            </DrawerPrimitive.Content>
        </DrawerPrimitive.Portal>
    );
}

export function DrawerTitle({ className, ...props }: React.ComponentProps<typeof DrawerPrimitive.Title>) {
    return <DrawerPrimitive.Title className={cn('text-xl font-extrabold', className)} {...props} />;
}

export function DrawerDescription({
    className,
    ...props
}: React.ComponentProps<typeof DrawerPrimitive.Description>) {
    return <DrawerPrimitive.Description className={cn('mt-1 text-sm text-muted-foreground', className)} {...props} />;
}
