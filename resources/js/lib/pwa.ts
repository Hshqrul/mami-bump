/** Pages that must keep working offline (kept in sync with OFFLINE_PAGES in public/sw.js). */
const OFFLINE_PAGES = ['/utama', '/alat', '/alat/sepakan', '/alat/kontraksi', '/tanda-bahaya'];
const WARM_FLAG = 'mami:offline-warmed';

/** Registers the service worker (public/sw.js): offline support + Web Push. */
export function registerServiceWorker(): void {
    if (!('serviceWorker' in navigator)) return;

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
            /* PWA features are optional – ignore registration failures */
        });
    });
}

/**
 * Fetch the offline pages once per browser session after the user is signed in, so the
 * service worker caches them (and their JS/CSS) – this is what lets the kick counter and
 * contraction timer open without internet even if the user never visited them.
 * Safe to call on every navigation: it only runs once per session.
 */
export function warmOfflinePages(version: string | null): void {
    if (!('serviceWorker' in navigator) || !navigator.onLine) return;
    try {
        if (sessionStorage.getItem(WARM_FLAG)) return;
        sessionStorage.setItem(WARM_FLAG, '1');
    } catch {
        /* sessionStorage unavailable – warm anyway */
    }

    navigator.serviceWorker.ready
        .then(() => {
            const run = () => {
                for (const path of OFFLINE_PAGES) {
                    // Full-page variant (Accept: text/html is what the worker keys on) – also pull the
                    // JS/CSS chunks it references so the page can boot offline.
                    fetch(path, { credentials: 'same-origin', headers: { Accept: 'text/html' } })
                        .then((res) => (res.ok ? res.text() : ''))
                        .then((html) => {
                            const assets = new Set(html.match(/\/build\/assets\/[^"'\s)]+\.(?:js|css)/g) ?? []);
                            assets.forEach((a) => fetch(a).catch(() => undefined));
                        })
                        .catch(() => undefined);

                    // Inertia (in-app navigation) variant.
                    fetch(path, {
                        credentials: 'same-origin',
                        headers: {
                            'X-Inertia': 'true',
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'text/html, application/xhtml+xml',
                            ...(version ? { 'X-Inertia-Version': version } : {}),
                        },
                    }).catch(() => undefined);
                }
            };
            if ('requestIdleCallback' in window) {
                (window as Window & { requestIdleCallback: (cb: () => void) => void }).requestIdleCallback(run);
            } else {
                setTimeout(run, 2000);
            }
        })
        .catch(() => undefined);
}
