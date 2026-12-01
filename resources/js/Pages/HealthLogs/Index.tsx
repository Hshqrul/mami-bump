import { Deferred, Head, Link, usePage } from '@inertiajs/react';
import { ChevronRight, Plus } from 'lucide-react';
import { lazy, Suspense } from 'react';
import EmptyState from '@/Components/EmptyState';
import HealthAlert from '@/Components/HealthAlert';
import MedicalDisclaimer from '@/Components/MedicalDisclaimer';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Skeleton } from '@/Components/ui/skeleton';
import { formatDateTime } from '@/lib/format';
import { MOOD_EMOJI } from '@/lib/health';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';
import type { SeriesPoint } from '@/Components/HealthCharts';

// Recharts is heavy: load it only when this page's charts render.
const HealthCharts = lazy(() => import('@/Components/HealthCharts'));

interface Log {
    id: number;
    logged_at: string;
    weight_kg: number | null;
    systolic: number | null;
    diastolic: number | null;
    blood_sugar_mmol: number | null;
    sugar_context: string | null;
    symptoms: string[];
    mood: number | null;
    alerts: string[];
    added_by: string | null;
}

function ChartsSkeleton() {
    return (
        <div aria-busy="true" className="space-y-3">
            <Skeleton className="h-11 w-full" />
            <Skeleton className="h-72 w-full" />
            <Skeleton className="h-72 w-full" />
        </div>
    );
}

export default function HealthLogsIndex({ recent }: { recent: Log[] }) {
    const t = useT();
    const { flash, series } = usePage<PageProps & { series?: SeriesPoint[] }>().props;

    const latest = {
        weight: recent.find((l) => l.weight_kg != null),
        bp: recent.find((l) => l.systolic != null),
        sugar: recent.find((l) => l.blood_sugar_mmol != null),
    };

    return (
        <>
            <Head title={t('health.title')} />

            <div className="mb-4 flex items-center justify-between gap-3">
                <h1 className="text-2xl font-extrabold">{t('health.title')}</h1>
                <Button asChild size="sm"><Link href="/log/baru"><Plus className="size-5" aria-hidden="true" />{t('health.add')}</Link></Button>
            </div>

            {flash.alerts && flash.alerts.length > 0 && <div className="mb-4"><HealthAlert codes={flash.alerts} /></div>}

            {recent.length === 0 ? (
                <EmptyState emoji="📈" title={t('health.empty')} hint={t('health.empty_hint')}>
                    <Button asChild><Link href="/log/baru"><Plus className="size-5" aria-hidden="true" />{t('health.add')}</Link></Button>
                </EmptyState>
            ) : (
                <div className="space-y-6">
                    <section aria-labelledby="latest-heading">
                        <h2 id="latest-heading" className="sr-only">{t('health.latest')}</h2>
                        <div className="grid grid-cols-3 gap-2">
                            {[
                                { label: t('health.weight'), value: latest.weight ? `${latest.weight.weight_kg}` : '—', unit: t('health.unit_kg'), warn: false },
                                { label: t('health.bp'), value: latest.bp ? `${latest.bp.systolic}/${latest.bp.diastolic}` : '—', unit: 'mmHg', warn: !!latest.bp?.alerts.includes('bp_high') },
                                { label: t('health.sugar'), value: latest.sugar ? `${latest.sugar.blood_sugar_mmol}` : '—', unit: 'mmol/L', warn: !!latest.sugar?.alerts.some((a) => a.startsWith('sugar')) },
                            ].map((s) => (
                                <Card key={s.label} className={cn('p-3 text-center', s.warn && 'bg-warning text-warning-foreground')}>
                                    <p className="text-xs font-semibold opacity-80">{s.label}</p>
                                    <p className="text-xl font-extrabold">{s.value}</p>
                                    <p className="text-[11px] opacity-70">{s.unit}</p>
                                </Card>
                            ))}
                        </div>
                    </section>

                    <Deferred data="series" fallback={<ChartsSkeleton />}>
                        {series && (
                            <Suspense fallback={<ChartsSkeleton />}>
                                <HealthCharts series={series} />
                            </Suspense>
                        )}
                    </Deferred>

                    <section aria-labelledby="recent-heading">
                        <h2 id="recent-heading" className="mb-2 text-lg font-bold">{t('health.recent')}</h2>
                        <ul className="space-y-2">
                            {recent.map((l) => (
                                <li key={l.id}>
                                    <Link href={route('health-logs.edit', l.id)} className="block">
                                        <Card className="flex items-center gap-3 p-4 transition-transform active:scale-[0.98] motion-reduce:active:scale-100">
                                            <span className="text-2xl" aria-hidden="true">{l.mood ? MOOD_EMOJI[l.mood - 1] : '📝'}</span>
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-bold">{formatDateTime(l.logged_at)}{l.added_by && <span className="ml-2 rounded-full bg-secondary px-2 py-0.5 text-xs font-semibold text-secondary-foreground">{t('partner.added_by', { name: l.added_by })}</span>}</p>
                                                <p className="truncate text-sm text-muted-foreground">
                                                    {[l.weight_kg != null && `${l.weight_kg} kg`, l.systolic != null && `${l.systolic}/${l.diastolic}`, l.blood_sugar_mmol != null && `${l.blood_sugar_mmol} mmol/L`]
                                                        .filter(Boolean).join(' · ') || t(`health.moods.${l.mood ?? 3}`)}
                                                </p>
                                                {l.symptoms.length > 0 && (
                                                    <p className="truncate text-xs text-muted-foreground">{l.symptoms.map((s) => t(`health.symptom_list.${s}`)).join(', ')}</p>
                                                )}
                                            </div>
                                            {l.alerts.length > 0 && <span className="rounded-full bg-warning px-2 py-1 text-xs font-bold text-warning-foreground">!</span>}
                                            <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
                                        </Card>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                </div>
            )}

            <MedicalDisclaimer />
        </>
    );
}
