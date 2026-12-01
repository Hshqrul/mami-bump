const LOCALE = 'ms-MY';
const TZ = 'Asia/Kuala_Lumpur';

export function formatDate(value: string | Date, opts: Intl.DateTimeFormatOptions = {}): string {
    const d = typeof value === 'string' ? new Date(value.length === 10 ? `${value}T00:00:00+08:00` : value) : value;
    return new Intl.DateTimeFormat(LOCALE, {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: TZ,
        ...opts,
    }).format(d);
}

export function formatDateTime(value: string | Date): string {
    return formatDate(value, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: 'numeric',
        minute: '2-digit',
        year: undefined,
    });
}

export function formatTime(value: string | Date): string {
    return formatDate(value, { hour: 'numeric', minute: '2-digit', day: undefined, month: undefined, year: undefined });
}

/** mm:ss or h:mm:ss for a duration in seconds. */
export function formatDuration(totalSeconds: number): string {
    const s = Math.max(0, Math.round(totalSeconds));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = s % 60;
    const pad = (n: number) => String(n).padStart(2, '0');
    return h > 0 ? `${h}:${pad(m)}:${pad(sec)}` : `${pad(m)}:${pad(sec)}`;
}
