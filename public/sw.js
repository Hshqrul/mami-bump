/* Mami Bump service worker
 *  1. Offline: app shell assets (cache-first), and the pages that must work without
 *     internet (kick counter, contraction timer, danger signs, home) – network-first
 *     with a cache fallback. Kick/contraction data itself lives in localStorage and is
 *     synced by the page when it is back online.
 *  2. Web Push for appointment reminders.
 *
 * Privacy: cached user pages are wiped when the user logs out or deletes their account.
 */

const VERSION = 'v1';
const STATIC_CACHE = `mami-static-${VERSION}`;
const PAGE_CACHE = `mami-pages-${VERSION}`;
const PRECACHE = ['/offline.html', '/manifest.webmanifest', '/icons/icon-192.png', '/icons/icon-512.png', '/icons/icon.svg'];

// Pages available offline (exact paths).
const OFFLINE_PAGES = ['/utama', '/alat', '/alat/sepakan', '/alat/kontraksi', '/tanda-bahaya'];
const NETWORK_TIMEOUT_MS = 4000;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((k) => ![STATIC_CACHE, PAGE_CACHE].includes(k)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

/** Inertia XHRs and full-page loads for the same path return different bodies, so key them apart. */
function pageKey(url, isInertia) {
    return new Request(`${url.origin}${url.pathname}?__sw=${isInertia ? 'inertia' : 'html'}`);
}

function withTimeout(promise, ms) {
    return new Promise((resolve, reject) => {
        const id = setTimeout(() => reject(new Error('timeout')), ms);
        promise.then(
            (v) => { clearTimeout(id); resolve(v); },
            (e) => { clearTimeout(id); reject(e); },
        );
    });
}

async function networkFirstPage(request, url, isInertia) {
    const cache = await caches.open(PAGE_CACHE);
    const key = pageKey(url, isInertia);
    const cached = await cache.match(key);

    const network = fetch(request).then((response) => {
        // Only keep real, successful, non-redirected responses (a redirect means "logged out").
        if (response.ok && !response.redirected && response.status === 200) {
            cache.put(key, response.clone());
        }
        return response;
    });

    if (cached) {
        // A cached copy exists: give up on a slow/dead network after a few seconds and use it.
        try {
            return await withTimeout(network, NETWORK_TIMEOUT_MS);
        } catch (err) {
            network.catch(() => undefined);
            return cached;
        }
    }

    // Nothing cached: a slow network is still better than the offline page, so keep waiting.
    try {
        return await network;
    } catch (err) {
        if (request.mode === 'navigate') {
            const offline = await caches.match('/offline.html');
            if (offline) return offline;
        }
        throw err;
    }
}

async function cacheFirst(request) {
    const cache = await caches.open(STATIC_CACHE);
    const cached = await cache.match(request);
    if (cached) return cached;
    const response = await fetch(request);
    if (response.ok) cache.put(request, response.clone());
    return response;
}

async function clearUserData() {
    await caches.delete(PAGE_CACHE);
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Logging out / deleting the account: wipe cached pages afterwards.
    if (request.method !== 'GET') {
        if (url.pathname === '/logout' || url.pathname === '/profil/padam-akaun') {
            event.respondWith(fetch(request).finally(() => clearUserData()));
        }
        return;
    }

    // Hashed build assets, icons, fonts: cache-first.
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname === '/manifest.webmanifest') {
        event.respondWith(cacheFirst(request));
        return;
    }

    const isInertia = request.headers.has('X-Inertia');
    // Full-page loads, Inertia visits, and the app's own pre-cache fetches (Accept: text/html).
    const wantsHtml = (request.headers.get('Accept') || '').includes('text/html');
    const isPageRequest = request.mode === 'navigate' || isInertia || wantsHtml;

    if (isPageRequest && OFFLINE_PAGES.includes(url.pathname)) {
        // Partial reloads (X-Inertia-Partial-Data) must hit the network – never serve them from the page cache.
        if (request.headers.has('X-Inertia-Partial-Data')) return;
        event.respondWith(networkFirstPage(request, url, isInertia));
        return;
    }

    // Any other navigation: network, with a friendly offline page as the fallback.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
    }
});

// ---------------------------------------------------------------- Web Push
self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch (e) {
        payload = { title: 'Mami Bump', body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        self.registration.showNotification(payload.title || 'Mami Bump', {
            body: payload.body || '',
            icon: payload.icon || '/icons/icon-192.png',
            badge: payload.badge || '/icons/badge-72.png',
            tag: payload.tag,
            data: payload.data || {},
            lang: 'ms',
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/utama';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const client of clients) {
                if ('focus' in client) {
                    client.navigate(url);
                    return client.focus();
                }
            }
            return self.clients.openWindow(url);
        }),
    );
});
