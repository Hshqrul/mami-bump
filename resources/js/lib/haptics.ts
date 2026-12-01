/** Light haptic feedback where supported (Android Chrome etc.). Silent no-op elsewhere. */
export function vibrate(pattern: number | number[] = 15): void {
    try {
        if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
            navigator.vibrate(pattern);
        }
    } catch {
        /* ignore */
    }
}

export const haptic = {
    tap: () => vibrate(12),
    success: () => vibrate([20, 40, 20]),
    warning: () => vibrate([60, 40, 60, 40, 60]),
};
