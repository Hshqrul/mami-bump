import { usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import type { ReactNode } from 'react';
import EmergencyButton from '@/Components/EmergencyButton';
import FlashMessage from '@/Components/FlashMessage';
import { BottomNav, SideNav } from '@/Components/Navigation';
import OfflineBanner from '@/Components/OfflineBanner';
import { useTheme } from '@/lib/theme';

/**
 * Main authenticated shell: bottom tabs on phones, side rail on tablet/desktop,
 * safe-area padding, page transition and the persistent emergency button.
 */
export default function AppLayout({ children }: { children: ReactNode }) {
    const { url } = usePage();
    useTheme(); // keep the theme class in sync with the saved preference

    return (
        <div className="min-h-dvh bg-background md:pl-60">
            <SideNav />
            <div className="pt-safe">
                <OfflineBanner />
            </div>
            <FlashMessage />

            {/* key = path, so each navigation fades/slides in (respects prefers-reduced-motion via MotionConfig). */}
            <motion.main
                key={url.split('?')[0]}
                initial={{ opacity: 0, y: 10 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.25, ease: 'easeOut' }}
                className="mx-auto w-full max-w-xl px-4 pt-4 pb-[calc(7rem+var(--safe-bottom))] md:max-w-3xl md:px-8 md:pt-8 md:pb-24"
            >
                {children}
            </motion.main>

            <EmergencyButton />
            <BottomNav />
        </div>
    );
}
