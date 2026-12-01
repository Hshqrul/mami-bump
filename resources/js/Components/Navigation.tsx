import { Link, usePage } from '@inertiajs/react';
import { Baby, CalendarHeart, HeartPulse, Home, UserRound, type LucideIcon } from 'lucide-react';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

interface Tab {
    key: string;
    href: string;
    icon: LucideIcon;
    /** URL prefixes that make this tab active */
    match: string[];
}

export const TABS: Tab[] = [
    { key: 'home', href: '/utama', icon: Home, match: ['/utama', '/temujanji'] },
    { key: 'weeks', href: '/minggu', icon: CalendarHeart, match: ['/minggu'] },
    { key: 'log', href: '/log', icon: HeartPulse, match: ['/log'] },
    { key: 'tools', href: '/alat', icon: Baby, match: ['/alat', '/tanda-bahaya'] },
    { key: 'profile', href: '/profil', icon: UserRound, match: ['/profil', '/pasangan'] },
];

/** A partner only gets the Log tab when the mother shared her health logs. */
function useVisibleTabs(): Tab[] {
    const { sharing } = usePage<PageProps>().props;
    return TABS.filter((tab) => tab.key !== 'log' || sharing?.canHealth !== false);
}

function useActiveKey(): string | null {
    const { url } = usePage();
    const path = url.split('?')[0];
    return TABS.find((tab) => tab.match.some((m) => path === m || path.startsWith(m + '/')))?.key ?? null;
}

/** Mobile bottom navigation (5 tabs). Hidden from md upwards. */
export function BottomNav() {
    const t = useT();
    const active = useActiveKey();
    const tabs = useVisibleTabs();

    return (
        <nav
            aria-label={t('nav.main')}
            className="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-card/95 pb-safe backdrop-blur md:hidden"
        >
            <ul className="mx-auto grid max-w-xl" style={{ gridTemplateColumns: `repeat(${tabs.length}, minmax(0, 1fr))` }}>
                {tabs.map(({ key, href, icon: Icon }) => {
                    const isActive = active === key;
                    return (
                        <li key={key}>
                            <Link
                                href={href}
                                prefetch
                                aria-current={isActive ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold transition-colors active:scale-95 motion-reduce:active:scale-100',
                                    isActive ? 'text-primary' : 'text-muted-foreground',
                                )}
                            >
                                <span
                                    className={cn(
                                        'flex h-8 w-14 items-center justify-center rounded-full transition-colors',
                                        isActive && 'bg-blush',
                                    )}
                                >
                                    <Icon className="size-6" strokeWidth={isActive ? 2.5 : 2} aria-hidden="true" />
                                </span>
                                {t(`nav.${key}`)}
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}

/** Tablet/desktop side rail. */
export function SideNav() {
    const t = useT();
    const active = useActiveKey();
    const tabs = useVisibleTabs();

    return (
        <aside className="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-border bg-card p-4 md:flex">
            <div className="mb-6 flex items-center gap-2 px-2 pt-2 text-xl font-extrabold text-primary">
                <span aria-hidden="true">🤰</span> {t('app_name')}
            </div>
            <nav aria-label={t('nav.main')} className="space-y-1">
                {tabs.map(({ key, href, icon: Icon }) => {
                    const isActive = active === key;
                    return (
                        <Link
                            key={key}
                            href={href}
                            aria-current={isActive ? 'page' : undefined}
                            className={cn(
                                'flex min-h-12 items-center gap-3 rounded-2xl px-4 font-semibold transition-colors',
                                isActive ? 'bg-blush text-primary' : 'text-muted-foreground hover:bg-muted',
                            )}
                        >
                            <Icon className="size-5" aria-hidden="true" />
                            {t(`nav.${key}`)}
                        </Link>
                    );
                })}
            </nav>
        </aside>
    );
}
