import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import FlashMessage from '@/Components/FlashMessage';
import { useT } from '@/lib/i18n';
import { useTheme } from '@/lib/theme';

/** Centered, calm shell for auth + onboarding screens. */
export default function GuestLayout({ children }: { children: ReactNode }) {
    const t = useT();
    useTheme();

    return (
        <div className="relative flex min-h-dvh flex-col bg-gradient-to-b from-blush via-background to-background pt-safe pb-safe">
            <FlashMessage />
            <div className="mx-auto flex w-full max-w-md flex-1 flex-col px-5 py-8">
                <Link href="/" className="mb-6 flex items-center justify-center gap-2 text-2xl font-extrabold text-primary">
                    <span aria-hidden="true">🤰</span> {t('app_name')}
                </Link>
                <div className="flex-1">{children}</div>
                <p className="mt-8 text-center text-xs text-muted-foreground">{t('disclaimer')}</p>
            </div>
        </div>
    );
}
