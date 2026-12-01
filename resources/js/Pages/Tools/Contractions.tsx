import { Head, Link, router, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ArrowLeft, Check, CloudOff, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import EmergencyActions from '@/Components/EmergencyActions';
import EmptyState from '@/Components/EmptyState';
import MedicalDisclaimer from '@/Components/MedicalDisclaimer';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { analyze, type Contraction } from '@/lib/contractions';
import { formatDateTime, formatDuration, formatTime } from '@/lib/format';
import { haptic } from '@/lib/haptics';
import { useT } from '@/lib/i18n';
import { flushQueue, queue, STORAGE_KEYS, useNow, usePersistentState, useSyncQueue, uuid } from '@/lib/offline';
import { useWakeLock } from '@/lib/wakeLock';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

interface ActiveSession {
    uuid: string;
    startedAt: number;
    items: Contraction[];
}

interface HistoryItem {
    id: number;
    started_at: string;
    contraction_count: number;
    average_duration_seconds: number | null;
    average_interval_seconds: number | null;
    pattern_511: boolean;
}

const mmss = (s: number | null) => (s === null ? '—' : formatDuration(s));

export default function Contractions({ history, canRecord }: { history: HistoryItem[]; canRecord: boolean }) {
    const t = useT();
    const { config, sharing } = usePage<PageProps>().props;
    const cfg = config.contractions;
    const [active, setActive] = usePersistentState<ActiveSession>(STORAGE_KEYS.activeContraction);
    const { pending, error } = useSyncQueue('contraction', ['history', 'lastContraction']);
    const [message, setMessage] = useState<string | null>(null);

    const items = active?.items ?? [];
    const open = items.length > 0 && items[items.length - 1].e === null;
    const running = active !== null;
    const now = useNow(running);
    useWakeLock(running);

    const analysis = useMemo(() => analyze(items, cfg), [items, cfg]);

    const warned = useRef(false);
    useEffect(() => {
        if (analysis.detected && !warned.current) {
            warned.current = true;
            haptic.warning();
        }
        if (!analysis.detected) warned.current = false;
    }, [analysis.detected]);

    const toggle = () => {
        haptic.tap();
        const ts = Date.now();
        setActive((prev) => {
            if (!prev) return { uuid: uuid(), startedAt: ts, items: [{ s: ts, e: null }] };
            const last = prev.items[prev.items.length - 1];
            if (last && last.e === null) {
                return { ...prev, items: [...prev.items.slice(0, -1), { ...last, e: ts }] };
            }
            return { ...prev, items: [...prev.items, { s: ts, e: null }] };
        });
    };

    const discard = () => {
        if (window.confirm(t('contractions.discard_confirm'))) setActive(null);
    };

    const finish = async () => {
        if (!active) return;
        const ended = Date.now();
        const closed = active.items.map((c) => (c.e === null ? { ...c, e: ended } : c));
        queue.add({
            id: active.uuid,
            type: 'contraction',
            payload: {
                client_uuid: active.uuid,
                started_at: new Date(active.startedAt).toISOString(),
                ended_at: new Date(ended).toISOString(),
                contractions: closed.map((c) => ({ started_at: new Date(c.s).toISOString(), ended_at: new Date(c.e as number).toISOString() })),
            },
        });
        setActive(null);
        haptic.success();
        const { failed } = navigator.onLine ? await flushQueue() : { failed: true };
        setMessage(failed ? t('contractions.saved_offline') : t('contractions.saved'));
        if (!failed) router.reload({ only: ['history', 'lastContraction'] });
    };

    const last = items[items.length - 1];
    const timerSec = last ? Math.max(0, Math.floor(((open ? now : now) - (open ? last.s : (last.e as number))) / 1000)) : 0;
    const rows = [...items].map((c, i) => ({ ...c, n: i + 1, interval: i > 0 ? Math.round((c.s - items[i - 1].s) / 1000) : null })).reverse();
    const progressMin = Math.floor(analysis.spanSeconds / 60);

    return (
        <>
            <Head title={t('contractions.title')} />

            <div className="mb-2 flex items-center gap-2">
                <Button asChild variant="ghost" size="icon" aria-label={t('common.back')}><Link href="/alat"><ArrowLeft className="size-6" aria-hidden="true" /></Link></Button>
                <h1 className="text-2xl font-extrabold">{t('contractions.title')}</h1>
            </div>
            {!canRecord && <p className="mb-4 rounded-2xl bg-secondary p-3 text-sm font-semibold text-secondary-foreground">{t('partner.read_only_tools', { name: sharing?.ownerName })}</p>}\n            {canRecord && (<>\n            <p className="mb-4 text-muted-foreground">{t('contractions.instructions')}</p>

            {analysis.detected && (
                <div role="alert" className="mb-4 rounded-2xl bg-destructive p-4 text-destructive-foreground">
                    <p className="text-lg font-extrabold">🚨 {t('contractions.alert_title')}</p>
                    <p className="mt-1 text-sm leading-relaxed">{t('contractions.alert_body')}</p>
                    <p className="mt-1 text-xs opacity-90">{t('contractions.alert_note')}</p>
                    <EmergencyActions />
                </div>
            )}

            {message && <p role="status" className="mb-4 rounded-2xl bg-secondary p-3 text-sm font-semibold text-secondary-foreground">{message}</p>}
            {error && pending.length > 0 && <p role="status" className="mb-4 rounded-2xl bg-warning p-3 text-sm font-semibold text-warning-foreground">{t('kicks.sync_error')}</p>}

            {/* Start / Stop */}
            <div className="flex flex-col items-center">
                <p className="text-sm font-semibold text-muted-foreground">{open ? t('contractions.now') : last ? t('contractions.rest') : t('contractions.idle')}</p>
                <p className="mb-4 font-mono text-5xl font-extrabold tabular-nums" role="timer" aria-label={formatDuration(timerSec)}>{formatDuration(timerSec)}</p>

                <motion.button
                    type="button"
                    onClick={toggle}
                    whileTap={{ scale: 0.94 }}
                    aria-label={open ? t('contractions.stop_label') : t('contractions.start_label')}
                    aria-pressed={open}
                    className={cn(
                        'flex size-52 touch-manipulation items-center justify-center rounded-full text-3xl font-extrabold shadow-soft select-none',
                        open ? 'bg-secondary text-secondary-foreground ring-8 ring-primary/40 motion-safe:animate-pulse' : 'bg-gradient-to-br from-[#f59ab2] to-primary text-primary-foreground dark:from-[#f39bb4] dark:to-[#d6567c]',
                    )}
                >
                    {open ? t('contractions.stop') : t('contractions.start')}
                </motion.button>
            </div>

            {/* Live stats */}
            <dl className="mt-6 grid grid-cols-3 gap-2 text-center">
                <Card className="p-3"><dt className="text-xs font-semibold text-muted-foreground">{t('contractions.avg_duration')}</dt><dd className="text-xl font-extrabold tabular-nums">{mmss(analysis.averageDuration)}</dd></Card>
                <Card className="p-3"><dt className="text-xs font-semibold text-muted-foreground">{t('contractions.avg_interval')}</dt><dd className="text-xl font-extrabold tabular-nums">{mmss(analysis.averageInterval)}</dd></Card>
                <Card className="p-3"><dt className="text-xs font-semibold text-muted-foreground">{t('contractions.list')}</dt><dd className="text-xl font-extrabold tabular-nums">{analysis.count}</dd></Card>
            </dl>

            {/* 5-1-1 progress */}
            <Card className="mt-3">
                <div className="flex items-center justify-between gap-2">
                    <p className="font-bold">{t('contractions.rule_title')}</p>
                    <Badge variant={analysis.detected ? 'warning' : 'muted'}>{t('contractions.progress', { minutes: Math.min(60, progressMin) })}</Badge>
                </div>
                <div className="mt-2 h-3 overflow-hidden rounded-full bg-muted" role="progressbar" aria-valuemin={0} aria-valuemax={100} aria-valuenow={Math.round(analysis.progress * 100)} aria-label={t('contractions.rule_title')}>
                    <div className={cn('h-full rounded-full transition-all', analysis.detected ? 'bg-destructive' : 'bg-primary')} style={{ width: `${analysis.progress * 100}%` }} />
                </div>
                <p className="mt-2 text-xs text-muted-foreground">{t('contractions.rule_body')}</p>
            </Card>

            {running && (
                <div className="mt-4 flex flex-wrap justify-center gap-2">
                    <Button variant="ghost" size="sm" className="text-destructive" onClick={discard}><Trash2 className="size-4" aria-hidden="true" />{t('contractions.discard')}</Button>
                    <Button size="sm" onClick={finish}><Check className="size-4" aria-hidden="true" />{t('contractions.finish')}</Button>
                </div>
            )}

            {/* List */}
            <section className="mt-6" aria-labelledby="c-list">
                <h2 id="c-list" className="mb-2 text-lg font-bold">{t('contractions.list')}</h2>
                {rows.length === 0 ? (
                    <EmptyState emoji="⏱️" title={t('contractions.empty')} hint={t('contractions.empty_hint')} />
                ) : (
                    <Card className="overflow-hidden p-0">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-semibold">{t('contractions.col_n')}</th>
                                    <th className="py-2 font-semibold">{t('contractions.col_start')}</th>
                                    <th className="py-2 font-semibold">{t('contractions.col_duration')}</th>
                                    <th className="px-4 py-2 font-semibold">{t('contractions.col_interval')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((r) => (
                                    <tr key={r.n} className="border-t border-border tabular-nums">
                                        <td className="px-4 py-2.5 font-bold">{r.n}</td>
                                        <td className="py-2.5">{formatTime(new Date(r.s))}</td>
                                        <td className="py-2.5">{r.e === null ? '…' : formatDuration(Math.round((r.e - r.s) / 1000))}</td>
                                        <td className="px-4 py-2.5">{r.interval === null ? '—' : formatDuration(r.interval)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Card>
                )}
            </section>

            </>)}\n\n            <section className="mt-8" aria-labelledby="c-history">
                <h2 id="c-history" className="mb-2 text-lg font-bold">{t('contractions.history')}</h2>
                {history.length === 0 && pending.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('contractions.history_empty')}</p>
                ) : (
                    <ul className="space-y-2">
                        {pending.map((p) => {
                            const pl = p.payload as { started_at: string; contractions: unknown[] };
                            return (
                                <li key={p.id}>
                                    <Card className="flex items-center gap-3 p-4">
                                        <CloudOff className="size-5 text-muted-foreground" aria-hidden="true" />
                                        <div className="flex-1"><p className="text-sm font-bold">{formatDateTime(pl.started_at)}</p><p className="text-sm text-muted-foreground">{t('contractions.count_label', { n: pl.contractions.length })}</p></div>
                                        <Badge variant="muted">{t('kicks.pending')}</Badge>
                                    </Card>
                                </li>
                            );
                        })}
                        {history.map((h) => (
                            <li key={h.id}>
                                <Card className="flex items-center gap-3 p-4">
                                    <div className="flex-1">
                                        <p className="text-sm font-bold">{formatDateTime(h.started_at)}</p>
                                        <p className="text-sm text-muted-foreground">{t('contractions.count_label', { n: h.contraction_count })} · {mmss(h.average_duration_seconds)} / {mmss(h.average_interval_seconds)}</p>
                                    </div>
                                    {h.pattern_511 && <Badge variant="warning">{t('contractions.pattern_detected')}</Badge>}
                                    {canRecord && <Button variant="ghost" size="icon" aria-label={t('common.delete')} onClick={() => window.confirm(t('contractions.discard_confirm')) && router.delete(route('contractions.destroy', h.id), { preserveScroll: true })}>
                                        <Trash2 className="size-4" aria-hidden="true" />
                                    </Button>}
                                </Card>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
            <MedicalDisclaimer />
        </>
    );
}
