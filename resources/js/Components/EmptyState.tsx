import type { ReactNode } from 'react';

/** Friendly empty state with an emoji "illustration". */
export default function EmptyState({ emoji, title, hint, children }: { emoji: string; title: string; hint?: string; children?: ReactNode }) {
    return (
        <div className="flex flex-col items-center rounded-3xl border-2 border-dashed border-input px-6 py-10 text-center">
            <div className="mb-3 flex size-20 items-center justify-center rounded-full bg-blush text-4xl" aria-hidden="true">{emoji}</div>
            <p className="text-lg font-bold">{title}</p>
            {hint && <p className="mt-1 max-w-xs text-sm text-muted-foreground">{hint}</p>}
            {children && <div className="mt-4">{children}</div>}
        </div>
    );
}
