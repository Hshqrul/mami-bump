import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { sendJson } from '@/lib/http';
import type { PageProps } from '@/types';

export type PushState = 'loading' | 'unsupported' | 'unavailable' | 'denied' | 'off' | 'on';

function urlBase64ToUint8Array(base64: string): Uint8Array<ArrayBuffer> {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    const out = new Uint8Array(new ArrayBuffer(raw.length));
    for (let i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
}

/** Web Push subscription state + actions for this device. */
export function usePush() {
    const vapid = usePage<PageProps>().props.config.vapidPublicKey;
    const [state, setState] = useState<PushState>('loading');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(false);

    useEffect(() => {
        let cancelled = false;
        (async () => {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                return !cancelled && setState('unsupported');
            }
            if (!vapid) return !cancelled && setState('unavailable');
            if (Notification.permission === 'denied') return !cancelled && setState('denied');
            try {
                const reg = await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.getSubscription();
                if (!cancelled) setState(sub ? 'on' : 'off');
            } catch {
                if (!cancelled) setState('unsupported');
            }
        })();
        return () => {
            cancelled = true;
        };
    }, [vapid]);

    const enable = useCallback(async () => {
        if (!vapid) return;
        setBusy(true);
        setError(false);
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                setState(permission === 'denied' ? 'denied' : 'off');
                return;
            }
            const reg = await navigator.serviceWorker.ready;
            const sub =
                (await reg.pushManager.getSubscription()) ??
                (await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(vapid) }));
            const json = sub.toJSON();
            const res = await sendJson('/push/subscribe', 'POST', {
                endpoint: json.endpoint,
                keys: json.keys,
                contentEncoding: (PushManager as unknown as { supportedContentEncodings?: string[] }).supportedContentEncodings?.[0] ?? 'aesgcm',
            });
            if (!res.ok) throw new Error('subscribe failed');
            setState('on');
        } catch {
            setError(true);
        } finally {
            setBusy(false);
        }
    }, [vapid]);

    const disable = useCallback(async () => {
        setBusy(true);
        setError(false);
        try {
            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.getSubscription();
            if (sub) {
                await sendJson('/push/subscribe', 'DELETE', { endpoint: sub.endpoint });
                await sub.unsubscribe();
            }
            setState('off');
        } catch {
            setError(true);
        } finally {
            setBusy(false);
        }
    }, []);

    return { state, busy, error, enable, disable };
}
