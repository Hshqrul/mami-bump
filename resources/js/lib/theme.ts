import { useCallback, useEffect, useState } from 'react';

export type ThemeMode = 'system' | 'light' | 'dark';
const KEY = 'mami-theme';

function read(): ThemeMode {
    try {
        const v = localStorage.getItem(KEY);
        return v === 'light' || v === 'dark' ? v : 'system';
    } catch {
        return 'system';
    }
}

function apply(mode: ThemeMode) {
    const dark =
        mode === 'dark' ||
        (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
}

export function useTheme() {
    const [mode, setMode] = useState<ThemeMode>('system');

    useEffect(() => {
        const initial = read();
        setMode(initial);
        apply(initial);

        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        const onChange = () => read() === 'system' && apply('system');
        mq.addEventListener('change', onChange);
        return () => mq.removeEventListener('change', onChange);
    }, []);

    const update = useCallback((next: ThemeMode) => {
        setMode(next);
        try {
            localStorage.setItem(KEY, next);
        } catch {
            /* storage unavailable */
        }
        apply(next);
    }, []);

    return { mode, setMode: update };
}
