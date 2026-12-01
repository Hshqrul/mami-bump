import { Head, Link, usePage } from '@inertiajs/react';
import { Baby, ChevronRight, ShieldAlert, Timer, WifiOff } from 'lucide-react';
import { Badge } from '@/Components/ui/badge';
import { Card } from '@/Components/ui/card';
import { formatDateTime } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

interface Props {
    lastKick: { started_at: string; kick_count: number; duration_seconds: number | null } | null;
    lastContraction: { started_at: string; contraction_count: number; pattern_511: boolean } | null;
}

export default function ToolsIndex({ lastKick, lastContraction }: Props) {
    const t = useT();
    const target = usePage<PageProps>().props.config.kicks.target;

    return (
        <>
            <Head title={t('tools.title')} />
            <h1 className="text-2xl font-extrabold">{t('tools.title')}</h1>
            <p className="mt-1 mb-4 flex items-center gap-1.5 text-muted-foreground"><WifiOff className="size-4" aria-hidden="true" />{t('tools.subtitle')}</p>

            <div className="space-y-3">
                <Link href="/alat/sepakan" className="block">
                    <Card className="flex items-center gap-4 bg-blush transition-transform active:scale-[0.98] motion-reduce:active:scale-100">
                        <div className="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-card text-primary"><Baby className="size-8" aria-hidden="true" /></div>
                        <div className="min-w-0 flex-1">
                            <p className="text-lg font-extrabold">{t('tools.kicks')}</p>
                            <p className="text-sm text-muted-foreground">{t('tools.kicks_hint', { target })}</p>
                            <p className="mt-1 text-xs font-semibold text-foreground/80">
                                {lastKick ? `${t('tools.last_session')}: ${formatDateTime(lastKick.started_at)} · ${t('tools.kicks_summary', { count: lastKick.kick_count, minutes: Math.round((lastKick.duration_seconds ?? 0) / 60) })}` : t('tools.none_yet')}
                            </p>
                        </div>
                        <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
                    </Card>
                </Link>

                <Link href="/alat/kontraksi" className="block">
                    <Card className="flex items-center gap-4 bg-lavender transition-transform active:scale-[0.98] motion-reduce:active:scale-100">
                        <div className="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-card text-secondary-foreground"><Timer className="size-8" aria-hidden="true" /></div>
                        <div className="min-w-0 flex-1">
                            <p className="text-lg font-extrabold">{t('tools.contractions')}</p>
                            <p className="text-sm text-muted-foreground">{t('tools.contractions_hint')}</p>
                            <p className="mt-1 flex flex-wrap items-center gap-2 text-xs font-semibold text-foreground/80">
                                {lastContraction ? `${t('tools.last_session')}: ${formatDateTime(lastContraction.started_at)} · ${t('tools.contractions_summary', { count: lastContraction.contraction_count })}` : t('tools.none_yet')}
                                {lastContraction?.pattern_511 && <Badge variant="warning">5-1-1</Badge>}
                            </p>
                        </div>
                        <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
                    </Card>
                </Link>

                <Link href="/tanda-bahaya" className="block">
                    <Card className="flex items-center gap-4 border-destructive/40 transition-transform active:scale-[0.98] motion-reduce:active:scale-100">
                        <div className="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-destructive text-destructive-foreground"><ShieldAlert className="size-8" aria-hidden="true" /></div>
                        <div className="flex-1">
                            <p className="text-lg font-extrabold">{t('tools.danger_signs')}</p>
                            <p className="text-sm text-muted-foreground">{t('tools.danger_signs_hint')}</p>
                        </div>
                        <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
                    </Card>
                </Link>
            </div>
        </>
    );
}
