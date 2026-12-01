import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { sendJson } from '@/lib/http';

/* ------------------------------------------------------------------ storage */

export const STORAGE_KEYS = {
    activeKick: 'mami:kick:active',
    activeContraction: 'mami:contraction:active',
    queue: 'mami:sync:queue',
} as const;

export function readJson<T>(key: string): T | null {
    try {
        const raw = localStorage.getItem(key);
        return raw ? (JSON.parse(raw) as T) : null;
    } catch {
        return null;
    }
}

export function writeJson(key: string, value: unknown): void {
    try {
        if (value === null || value === undefined) localStorage.removeItem(key);
        else localStorage.setItem(key, JSON.stringify(value));
    } catch {
        /* storage full/unavailable – the in-memory state still works */
    }
}

/** useState that persists to localStorage (so an active session survives reloads and being offline). */
export function usePersistentState<T>(key: string): [T | null, (next: T | null | ((prev: T | null) => T | null)) => void] {
    const [value, setValue] = useState<T | null>(() => readJson<T>(key));

    const set = useCallback(
        (next: T | null | ((prev: T | null) => T | null)) => {
            setValue((prev) => {
                const resolved = typeof next === 'function' ? (next as (p: T | null) => T | null)(prev) : next;
                writeJson(key, resolved);
                return resolved;
            });
        },
        [key],
    );

    return [value, set];
}

/** Re-render every `ms` while `active`. Timestamps are computed from Date.now(), so no drift. */
export function useNow(active: boolean, ms = 1000): number {
    const [now, setNow] = useState(() => Date.now());
    useEffect(() => {
        if (!active) return;
        setNow(Date.now());
        const id = window.setInterval(() => setNow(Date.now()), ms);
        return () => window.clearInterval(id);
    }, [active, ms]);
    return now;
}

/* --------------------------------------------------------------- sync queue */

export type QueueItemType = 'kick' | 'contraction';

export interface QueueItem<P = Record<string, unknown>> {
    id: string; // client_uuid
    type: QueueItemType;
    payload: P;
}

const ENDPOINTS: Record<QueueItemType, string> = {
    kick: '/alat/sepakan',
    contraction: '/alat/kontraksi',
};

export const queue = {
    all(): QueueItem[] {
        return readJson<QueueItem[]>(STORAGE_KEYS.queue) ?? [];
    },
    add(item: QueueItem): void {
        const items = queue.all().filter((i) => i.id !== item.id);
        writeJson(STORAGE_KEYS.queue, [...items, item]);
        window.dispatchEvent(new Event('mami:queue'));
    },
    remove(id: string): void {
        writeJson(STORAGE_KEYS.queue, queue.all().filter((i) => i.id !== id));
        window.dispatchEvent(new Event('mami:queue'));
    },
};

let flushing: Promise<{ synced: number; failed: boolean }> | null = null;

/**
 * Send queued sessions to the server, oldest first. The server is idempotent on
 * client_uuid, so retrying is always safe. Stops at the first transient failure
 * (offline, expired session, 5xx) and keeps the rest for later.
 */
export function flushQueue(): Promise<{ synced: number; failed: boolean }> {
    if (flushing) return flushing;

    flushing = (async () => {
        let synced = 0;
        for (const item of queue.all()) {
            try {
                const res = await sendJson(ENDPOINTS[item.type], 'POST', item.payload);
                if (res.ok) {
                    queue.remove(item.id);
                    synced++;
                } else if (res.status === 422) {
                    queue.remove(item.id); // permanently invalid – drop so it cannot block the queue
                } else {
                    return { synced, failed: true }; // 401/419/5xx: try again later
                }
            } catch {
                return { synced, failed: true }; // network error
            }
        }
        return { synced, failed: false };
    })().finally(() => {
        flushing = null;
    });

    return flushing;
}

/** Pending items of a type + auto-sync when the device is (back) online. */
export function useSyncQueue(type: QueueItemType, reloadProps: string[]) {
    const [pending, setPending] = useState<QueueItem[]>([]);
    const [error, setError] = useState(false);
    const reload = useRef(reloadProps);
    reload.current = reloadProps;

    const refresh = useCallback(() => setPending(queue.all().filter((i) => i.type === type)), [type]);

    const sync = useCallback(async () => {
        if (queue.all().length === 0) return;
        const { synced, failed } = await flushQueue();
        setError(failed);
        refresh();
        if (synced > 0) router.reload({ only: reload.current });
    }, [refresh]);

    useEffect(() => {
        refresh();
        if (navigator.onLine) void sync();

        const onOnline = () => void sync();
        window.addEventListener('online', onOnline);
        window.addEventListener('mami:queue', refresh);
        const id = window.setInterval(() => navigator.onLine && queue.all().length > 0 && void sync(), 30_000);
        return () => {
            window.removeEventListener('online', onOnline);
            window.removeEventListener('mami:queue', refresh);
            window.clearInterval(id);
        };
    }, [refresh, sync]);

    return { pending, error, sync };
}

/** crypto.randomUUID with a fallback for older WebViews. */
export function uuid(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) return crypto.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });
}
