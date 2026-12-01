import { useEffect } from 'react';

/** Keep the screen on while a timer is running (where supported). Silent no-op otherwise. */
export function useWakeLock(active: boolean): void {
    useEffect(() => {
        if (!active || !('wakeLock' in navigator)) return;
        let lock: WakeLockSentinel | null = null;
        let cancelled = false;

        const acquire = async () => {
            try {
                lock = await navigator.wakeLock.request('screen');
                if (cancelled) void lock.release();
            } catch {
                /* denied (battery saver etc.) */
            }
        };
        const onVisible = () => document.visibilityState === 'visible' && void acquire();

        void acquire();
        document.addEventListener('visibilitychange', onVisible);
        return () => {
            cancelled = true;
            document.removeEventListener('visibilitychange', onVisible);
            void lock?.release();
        };
    }, [active]);
}
