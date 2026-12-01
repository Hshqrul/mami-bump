import { Deferred, Head, usePage } from '@inertiajs/react';
import { Baby, ChevronLeft, ChevronRight, Lightbulb, Ruler, Scale, Sparkles } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import MedicalDisclaimer from '@/Components/MedicalDisclaimer';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Skeleton } from '@/Components/ui/skeleton';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

interface WeekContent {
    week: number;
    baby_size_fruit: string;
    baby_size_emoji: string;
    length_cm: number;
    weight_g: number;
    baby_development: string;
    mother_changes: string;
    tips: string;
}

interface Props {
    currentWeek: number;
    initialWeek: number;
    weeks?: WeekContent[];
}

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function trimesterOf(week: number): 1 | 2 | 3 {
    return week < 14 ? 1 : week < 28 ? 2 : 3;
}

function formatWeight(g: number, t: ReturnType<typeof useT>): string {
    return g >= 1000 ? t('weeks.kg', { n: (g / 1000).toFixed(2).replace(/\.?0+$/, '') }) : t('weeks.grams', { n: Math.round(g) });
}

function WeeksSkeleton() {
    return (
        <div aria-busy="true" aria-live="polite">
            <div className="flex gap-2 overflow-hidden">
                {Array.from({ length: 8 }).map((_, i) => <Skeleton key={i} className="h-11 w-16 shrink-0 rounded-full" />)}
            </div>
            <Skeleton className="mt-4 h-28 w-full" />
            <Skeleton className="mt-3 h-40 w-full" />
            <Skeleton className="mt-3 h-32 w-full" />
        </div>
    );
}

function Carousel({ weeks, currentWeek, initialWeek }: { weeks: WeekContent[]; currentWeek: number; initialWeek: number }) {
    const t = useT();
    const { pregnancy } = usePage<PageProps>().props;
    const scroller = useRef<HTMLDivElement>(null);
    const chips = useRef<HTMLDivElement>(null);
    const startIndex = Math.max(0, weeks.findIndex((w) => w.week === initialWeek));
    const [index, setIndex] = useState(startIndex);

    const goTo = useCallback((i: number, smooth = true) => {
        const el = scroller.current;
        if (!el) return;
        const clamped = Math.max(0, Math.min(weeks.length - 1, i));
        el.scrollTo({ left: clamped * el.clientWidth, behavior: smooth && !prefersReducedMotion() ? 'smooth' : 'auto' });
        setIndex(clamped);
    }, [weeks.length]);

    // Open on the requested/current week without animating.
    useEffect(() => {
        goTo(startIndex, false);
    }, [startIndex, goTo]);

    // Keep the active chip visible.
    useEffect(() => {
        const chip = chips.current?.querySelector<HTMLElement>('[aria-current="true"]');
        chip?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
    }, [index]);

    // Sync the selected chip while the user swipes.
    const raf = useRef(0);
    const onScroll = () => {
        cancelAnimationFrame(raf.current);
        raf.current = requestAnimationFrame(() => {
            const el = scroller.current;
            if (!el) return;
            const i = Math.round(el.scrollLeft / el.clientWidth);
            setIndex((prev) => (prev === i ? prev : i));
        });
    };

    const onKeyDown = (e: React.KeyboardEvent) => {
        if (e.key === 'ArrowRight') goTo(index + 1);
        if (e.key === 'ArrowLeft') goTo(index - 1);
    };

    const currentIdx = weeks.findIndex((w) => w.week === currentWeek);

    return (
        <>
            {/* Week selector */}
            <div ref={chips} role="group" aria-label={t('weeks.chips')} className="no-scrollbar -mx-4 flex snap-x gap-2 overflow-x-auto px-4 py-1 md:mx-0 md:px-0">
                {weeks.map((w, i) => {
                    const active = i === index;
                    const isCurrent = w.week === currentWeek;
                    return (
                        <button
                            key={w.week}
                            type="button"
                            aria-current={active ? 'true' : undefined}
                            aria-label={t('weeks.week_n', { n: w.week }) + (isCurrent ? `, ${t('weeks.this_week')}` : '')}
                            onClick={() => goTo(i)}
                            className={cn(
                                'relative flex h-12 min-w-14 shrink-0 snap-center flex-col items-center justify-center rounded-2xl border-2 px-3 text-sm font-bold transition-colors active:scale-95 motion-reduce:active:scale-100',
                                active ? 'border-primary bg-primary text-primary-foreground shadow-soft' : 'border-input bg-card text-foreground',
                            )}
                        >
                            <span aria-hidden="true">{w.week}</span>
                            {isCurrent && <span aria-hidden="true" className={cn('absolute bottom-1 size-1.5 rounded-full', active ? 'bg-primary-foreground' : 'bg-primary')} />}
                        </button>
                    );
                })}
            </div>

            {/* Swipeable slides */}
            <div
                ref={scroller}
                onScroll={onScroll}
                onKeyDown={onKeyDown}
                tabIndex={0}
                role="region"
                aria-roledescription="carousel"
                aria-label={t('weeks.title')}
                className="no-scrollbar mt-4 flex snap-x snap-mandatory overflow-x-auto rounded-3xl focus-visible:outline-3"
            >
                {weeks.map((w, i) => (
                    <article
                        key={w.week}
                        role="group"
                        aria-roledescription="slide"
                        aria-label={t('weeks.slide_label', { n: w.week, total: weeks.length })}
                        aria-hidden={i !== index}
                        className="w-full shrink-0 snap-center snap-always space-y-3 px-0.5"
                    >
                        <div className="rounded-3xl bg-gradient-to-br from-blush via-peach to-lavender p-5 shadow-soft">
                            <div className="flex items-center gap-4">
                                <span className="text-6xl" aria-hidden="true">{w.baby_size_emoji}</span>
                                <div className="min-w-0">
                                    <p className="text-sm font-bold text-foreground/70">{t('weeks.week_n', { n: w.week })}</p>
                                    <h2 className="text-2xl leading-tight font-extrabold">{t('dashboard.size_like', { fruit: w.baby_size_fruit })}</h2>
                                    <div className="mt-2 flex flex-wrap gap-2">
                                        <Badge variant="lavender">{t('trimester.short', { n: trimesterOf(w.week) })}</Badge>
                                        {w.week === currentWeek && <Badge variant="success"><Sparkles className="size-3" aria-hidden="true" />{t('weeks.this_week')}</Badge>}
                                    </div>
                                </div>
                            </div>
                            <dl className="mt-4 grid grid-cols-2 gap-3">
                                <div className="rounded-2xl bg-card/80 p-3">
                                    <dt className="flex items-center gap-1 text-xs font-semibold text-muted-foreground"><Ruler className="size-3.5" aria-hidden="true" />{t('weeks.length')}</dt>
                                    <dd className="text-lg font-extrabold">{t('weeks.cm', { n: Number(w.length_cm).toString() })}</dd>
                                </div>
                                <div className="rounded-2xl bg-card/80 p-3">
                                    <dt className="flex items-center gap-1 text-xs font-semibold text-muted-foreground"><Scale className="size-3.5" aria-hidden="true" />{t('weeks.weight')}</dt>
                                    <dd className="text-lg font-extrabold">{formatWeight(Number(w.weight_g), t)}</dd>
                                </div>
                            </dl>
                        </div>

                        <Card>
                            <h3 className="mb-2 flex items-center gap-2 font-bold"><Baby className="size-5 text-primary" aria-hidden="true" />{t('weeks.development')}</h3>
                            <p className="leading-relaxed">{w.baby_development}</p>
                        </Card>
                        <Card>
                            <h3 className="mb-2 flex items-center gap-2 font-bold"><span aria-hidden="true">🤰</span>{t('weeks.mother')}</h3>
                            <p className="leading-relaxed">{w.mother_changes}</p>
                        </Card>
                        <Card className="bg-warning text-warning-foreground">
                            <h3 className="mb-2 flex items-center gap-2 font-bold"><Lightbulb className="size-5" aria-hidden="true" />{t('weeks.tips')}</h3>
                            <p className="leading-relaxed">{w.tips}</p>
                        </Card>
                    </article>
                ))}
            </div>

            {/* Controls */}
            <div className="mt-4 flex items-center justify-between gap-3">
                <Button variant="outline" size="icon" aria-label={t('weeks.prev')} disabled={index === 0} onClick={() => goTo(index - 1)}>
                    <ChevronLeft className="size-5" aria-hidden="true" />
                </Button>
                {currentIdx >= 0 && index !== currentIdx && (
                    <Button variant="soft" size="sm" onClick={() => goTo(currentIdx)}>{t('weeks.go_current')}</Button>
                )}
                <Button variant="outline" size="icon" aria-label={t('weeks.next')} disabled={index === weeks.length - 1} onClick={() => goTo(index + 1)}>
                    <ChevronRight className="size-5" aria-hidden="true" />
                </Button>
            </div>
            <p className="mt-4 text-center text-xs text-muted-foreground">{t('weeks.estimate')}</p>
            {pregnancy?.baby_nickname && <p className="sr-only">{pregnancy.baby_nickname}</p>}
        </>
    );
}

export default function WeeksIndex({ currentWeek, initialWeek }: Props) {
    const t = useT();
    const { weeks } = usePage<Props & PageProps>().props;

    return (
        <>
            <Head title={t('nav.weeks')} />
            <h1 className="text-2xl font-extrabold">{t('weeks.title')}</h1>
            <p className="mt-1 mb-4 text-muted-foreground">{t('weeks.subtitle')}</p>

            <Deferred data="weeks" fallback={<WeeksSkeleton />}>
                {weeks && <Carousel weeks={weeks} currentWeek={currentWeek} initialWeek={initialWeek} />}
            </Deferred>

            <MedicalDisclaimer />
        </>
    );
}
