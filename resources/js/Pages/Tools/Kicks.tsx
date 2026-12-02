import { Head, Link, router, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ArrowLeft, Check, CloudOff, Trash2, Undo2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import EmergencyActions from '@/Components/EmergencyActions';
import EmptyState from '@/Components/EmptyState';
import MedicalDisclaimer from '@/Components/MedicalDisclaimer';
import ProgressRing from '@/Components/ProgressRing';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { formatDateTime, formatDuration } from '@/lib/format';
import { haptic } from '@/lib/haptics';
import { sendJson } from '@/lib/http';
import { useT } from '@/lib/i18n';
import { flushQueue, queue, STORAGE_KEYS, useNow, usePersistentState, useSyncQueue, uuid } from '@/lib/offline';
import { useWakeLock } from '@/lib/wakeLock';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

type Outcome = 'target_reached' | 'red_flag' | 'incomplete';

interface ActiveSession {
    uuid: string;
    startedAt: number;
    kicks: number[];
}

interface HistoryItem {
    id: number;
    started_at: string;
    duration_seconds: number | null;
    kick_count: number;
    outcome: Outcome;
}

function outcomeOf(count: number, durationSeconds: number, cfg: PageProps['config']['kicks']): Outcome {
    if (count >= cfg.target) return 'target_reached';
    return durationSeconds >= cfg.window_minutes * 60 ? 'red_flag' : 'incomplete';
}

const OUTCOME_BADGE: Record<Outcome, 'success' | 'warning' | 'muted'> = { target_reached: 'success', red_flag: 'warning', incomplete: 'muted' };

export default function Kicks({ history, canRecord }: { history: HistoryItem[]; canRecord: boolean }) {
    const t = useT();
    const { config, sharing } = usePage<PageProps>().props;
    const cfg = config.kicks;
    const [active, setActive] = usePersistentState<ActiveSession>(STORAGE_KEYS.activeKick);
    const { pending, error } = useSyncQueue('kick', ['history', 'lastKick']);
    const [message, setMessage] = useState<string | null>(null);

    const running = active !== null;
    const now = useNow(running);
    useWakeLock(running);

    const count = active?.kicks.length ?? 0;
    const reached = count >= cfg.target;
    // Once the target is reached the clock stops at the moment of the 10th kick.
    const endMs = reached && active ? active.kicks[cfg.target - 1] : now;
    const elapsedSec = active ? Math.max(0, Math.floor((endMs - active.startedAt) / 1000)) : 0;
    const redFlag = !!active && !reached && elapsedSec >= cfg.window_minutes * 60;
    const hours = cfg.window_minutes / 60;

    // Strong haptic once when the red flag appears / when the target is reached.
    const warned = useRef(false);
    useEffect(() => {
        if (redFlag && !warned.current) {
            warned.current = true;
            haptic.warning();
        }
        if (!active) warned.current = false;
    }, [redFlag, active]);

    // Always the latest session, so rapid taps never work from a stale render.
    const activeRef = useRef(active);
    activeRef.current = active;

    const tap = () => {
        haptic.tap();
        const prev = activeRef.current;
        if (prev && prev.kicks.length >= cfg.target) return; // goal reached – save the session

        const ts = Date.now();
        const next: ActiveSession = prev ? { ...prev, kicks: [...prev.kicks, ts] } : { uuid: uuid(), startedAt: ts, kicks: [ts] };
        if (next.kicks.length === cfg.target) haptic.success();

        activeRef.current = next;
        setActive(next);

        // Let a partner who follows live know about this kick. Best effort and only while online:
        // kicks made offline are reported when the session is saved and synced.
        if (navigator.onLine) {
            void sendJson('/alat/sepakan/ping', 'POST', { client_uuid: next.uuid, count: next.kicks.length }).catch(() => undefined);
        }
    };

    const undo = () => setActive((prev) => (prev && prev.kicks.length > 1 ? { ...prev, kicks: prev.kicks.slice(0, -1) } : null));

    const discard = () => {
        if (window.confirm(t('kicks.discard_confirm'))) setActive(null);
    };

    const finish = async () => {
        if (!active) return;
        const ended = reached ? active.kicks[cfg.target - 1] : Date.now();
        queue.add({
            id: active.uuid,
            type: 'kick',
            payload: {
                client_uuid: active.uuid,
                started_at: new Date(active.startedAt).toISOString(),
                ended_at: new Date(Math.max(ended, active.startedAt)).toISOString(),
                kick_timestamps: active.kicks.map((k) => new Date(k).toISOString()),
            },
        });
        setActive(null);
        haptic.success();

        const { failed } = navigator.onLine ? await flushQueue() : { failed: true };
        setMessage(failed ? t('kicks.saved_offline') : t('kicks.saved'));
        if (!failed) router.reload({ only: ['history', 'lastKick'] });
    };

    const pendingItems = pending.map((p) => {
        const pl = p.payload as { started_at: string; ended_at: string; kick_timestamps: string[] };
        const dur = Math.round((Date.parse(pl.ended_at) - Date.parse(pl.started_at)) / 1000);
        return { key: p.id, started_at: pl.started_at, duration: dur, count: pl.kick_timestamps.length, outcome: outcomeOf(pl.kick_timestamps.length, dur, cfg) };
    });

    return (
        <>
            <Head title={t('kicks.title')} />

            <div className="mb-2 flex items-center gap-2">
                <Button asChild variant="ghost" size="icon" aria-label={t('common.back')}><Link href="/alat"><ArrowLeft className="size-6" aria-hidden="true" /></Link></Button>
                <h1 className="text-2xl font-extrabold">{t('kicks.title')}</h1>
            </div>
            {!canRecord && <p className="mb-4 rounded-2xl bg-secondary p-3 text-sm font-semibold text-secondary-foreground">{t('partner.read_only_tools', { name: sharing?.ownerName })}</p>}\n            {canRecord && (<>\n            <p className="mb-4 text-muted-foreground">{t('kicks.instructions', { target: cfg.target })}</p>

            {redFlag && (
                <div role="alert" className="mb-4 rounded-2xl bg-destructive p-4 text-destructive-foreground">
                    <p className="text-lg font-extrabold">🚨 {t('kicks.red_flag_title')}</p>
                    <p className="mt-1 text-sm leading-relaxed">{t('kicks.red_flag_body', { target: cfg.target, hours })}</p>
                    <p className="mt-1 text-xs opacity-90">{t('kicks.red_flag_note')}</p>
                    <EmergencyActions />
                </div>
            )}

            {reached && (
                <div role="status" className="mb-4 rounded-2xl bg-success p-4 text-success-foreground">
                    <p className="text-lg font-extrabold">{t('kicks.target_reached_title')}</p>
                    <p className="mt-1 text-sm">{t('kicks.target_reached_body', { count, minutes: Math.max(1, Math.round(elapsedSec / 60)) })}</p>
                </div>
            )}

            {message && <p role="status" className="mb-4 rounded-2xl bg-secondary p-3 text-sm font-semibold text-secondary-foreground">{message}</p>}
            {error && pending.length > 0 && <p role="status" className="mb-4 rounded-2xl bg-warning p-3 text-sm font-semibold text-warning-foreground">{t('kicks.sync_error')}</p>}

            <div className="flex flex-col items-center">
                <div className="mb-3 text-center" aria-live="off">
                    <p className="text-sm font-semibold text-muted-foreground">{t('kicks.elapsed')}</p>
                    <p className="font-mono text-4xl font-extrabold tabular-nums" role="timer" aria-label={`${t('kicks.elapsed')} ${formatDuration(elapsedSec)}`}>{formatDuration(elapsedSec)}</p>
                </div>

                <ProgressRing value={(Math.min(count, cfg.target) / cfg.target) * 100} size={300} stroke={16} label={t('kicks.count_of', { count, target: cfg.target })}>
                    <motion.button
                        type="button"
                        onClick={tap}
                        whileTap={{ scale: 0.93 }}
                        disabled={reached}
                        aria-label={t('kicks.tap_label')}
                        className={cn(
                            'flex aspect-square h-[calc(100%-3.5rem)] touch-manipulation flex-col items-center justify-center rounded-full text-primary-foreground shadow-soft select-none disabled:opacity-60',
                            'bg-gradient-to-br from-[#f59ab2] to-primary dark:from-[#f39bb4] dark:to-[#d6567c]',
                        )}
                    >
                        <span className="text-6xl leading-none font-extrabold tabular-nums">{count}</span>
                        <span className="mt-1 text-sm font-semibold opacity-90">{count === 0 ? t('kicks.start_hint') : t('kicks.of_target', { target: cfg.target })}</span>
                    </motion.button>
                </ProgressRing>

                {running && (
                    <div className="mt-5 flex w-full flex-wrap justify-center gap-2">
                        <Button variant="outline" size="sm" onClick={undo}><Undo2 className="size-4" aria-hidden="true" />{t('kicks.undo')}</Button>
                        <Button variant="ghost" size="sm" className="text-destructive" onClick={discard}><Trash2 className="size-4" aria-hidden="true" />{t('kicks.discard')}</Button>
                        <Button size="sm" onClick={finish} className={reached ? 'w-full' : ''}><Check className="size-4" aria-hidden="true" />{t('kicks.finish')}</Button>
                    </div>
                )}
                {!running && <p className="mt-5 max-w-xs text-center text-sm text-muted-foreground">{t('kicks.tip')}</p>}
            </div>

            </>)}\n\n            <section className="mt-8" aria-labelledby="kick-history">
                <h2 id="kick-history" className="mb-2 text-lg font-bold">{t('kicks.history')}</h2>
                {history.length === 0 && pendingItems.length === 0 ? (
                    <EmptyState emoji="👶" title={t('kicks.history_empty')} hint={t('kicks.history_empty_hint')} />
                ) : (
                    <ul className="space-y-2">
                        {pendingItems.map((p) => (
                            <li key={p.key}>
                                <Card className="flex items-center gap-3 p-4">
                                    <CloudOff className="size-5 text-muted-foreground" aria-hidden="true" />
                                    <div className="flex-1">
                                        <p className="text-sm font-bold">{formatDateTime(p.started_at)}</p>
                                        <p className="text-sm text-muted-foreground">{t('kicks.kicks_label', { n: p.count })} · {t('kicks.minutes', { n: Math.round(p.duration / 60) })}</p>
                                    </div>
                                    <Badge variant="muted">{t('kicks.pending')}</Badge>
                                </Card>
                            </li>
                        ))}
                        {history.map((h) => (
                            <li key={h.id}>
                                <Card className="flex items-center gap-3 p-4">
                                    <div className="flex-1">
                                        <p className="text-sm font-bold">{formatDateTime(h.started_at)}</p>
                                        <p className="text-sm text-muted-foreground">{t('kicks.kicks_label', { n: h.kick_count })} · {t('kicks.minutes', { n: Math.round((h.duration_seconds ?? 0) / 60) })}</p>
                                    </div>
                                    <Badge variant={OUTCOME_BADGE[h.outcome]}>{t(`kicks.outcome.${h.outcome}`)}</Badge>
                                    {canRecord && <Button variant="ghost" size="icon" aria-label={t('common.delete')} onClick={() => window.confirm(t('kicks.discard_confirm')) && router.delete(route('kicks.destroy', h.id), { preserveScroll: true })}>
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
