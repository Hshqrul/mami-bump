import { usePage } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { CheckCircle2, TriangleAlert } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { PageProps } from '@/types';

/** Auto-dismissing toast for flash messages. */
export default function FlashMessage() {
    const { flash } = usePage<PageProps>().props;
    const message = flash?.success || flash?.error || null;
    const isError = !!flash?.error;
    const [visible, setVisible] = useState<string | null>(null);

    useEffect(() => {
        if (!message) return;
        setVisible(message);
        const id = window.setTimeout(() => setVisible(null), 4000);
        return () => window.clearTimeout(id);
    }, [message]);

    return (
        <div className="pointer-events-none fixed inset-x-0 top-0 z-[60] flex justify-center px-4 pt-[calc(0.75rem+var(--safe-top))]">
            <AnimatePresence>
                {visible && (
                    <motion.div
                        role="status"
                        initial={{ opacity: 0, y: -16 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -16 }}
                        className={`pointer-events-auto flex items-center gap-2 rounded-2xl px-4 py-3 text-sm font-semibold shadow-lg ${isError ? 'bg-destructive text-destructive-foreground' : 'bg-success text-success-foreground'}`}
                    >
                        {isError ? <TriangleAlert className="size-5" aria-hidden="true" /> : <CheckCircle2 className="size-5" aria-hidden="true" />}
                        {visible}
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
