import type { SharedConfig } from '@/types';

export interface Contraction {
    s: number; // start (ms epoch)
    e: number | null; // end (ms epoch) – null while in progress
}

export interface Analysis {
    detected: boolean;
    count: number;
    runCount: number;
    spanSeconds: number;
    /** 0–1 progress through the 1-hour window (only while durations are long enough) */
    progress: number;
    averageDuration: number | null;
    averageInterval: number | null;
    lastInterval: number | null;
}

/**
 * 5-1-1 detection. Mirror of App\Services\ContractionAnalyzer (PHP) – keep both in sync.
 * Contractions every <= 5 min, avg duration >= 45 s ("about a minute"), sustained >= 1 h,
 * measured on the most recent unbroken run.
 */
export function analyze(items: Contraction[], cfg: SharedConfig['contractions']): Analysis {
    const done = items
        .filter((c): c is { s: number; e: number } => c.e !== null && c.e >= c.s)
        .map((c) => ({ s: Math.floor(c.s / 1000), e: Math.floor(c.e / 1000) }))
        .sort((a, b) => a.s - b.s);

    const count = done.length;
    const empty: Analysis = { detected: false, count, runCount: 0, spanSeconds: 0, progress: 0, averageDuration: null, averageInterval: null, lastInterval: null };
    if (count === 0) return empty;

    let first = count - 1;
    while (first > 0 && done[first].s - done[first - 1].s <= cfg.max_interval_seconds) first--;
    const run = done.slice(first);

    const durations = run.map((c) => c.e - c.s);
    const intervals = run.slice(1).map((c, i) => c.s - run[i].s);
    const span = run[run.length - 1].e - run[0].s;
    const avgDuration = Math.round(durations.reduce((a, b) => a + b, 0) / run.length);
    const avgInterval = intervals.length ? Math.round(intervals.reduce((a, b) => a + b, 0) / intervals.length) : null;
    const durationOk = avgDuration >= cfg.min_duration_seconds;

    return {
        detected: span >= cfg.min_span_seconds && run.length >= cfg.min_contractions && durationOk,
        count,
        runCount: run.length,
        spanSeconds: span,
        progress: durationOk && run.length > 1 ? Math.min(1, span / cfg.min_span_seconds) : 0,
        averageDuration: avgDuration,
        averageInterval: avgInterval,
        lastInterval: count > 1 ? done[count - 1].s - done[count - 2].s : null,
    };
}
