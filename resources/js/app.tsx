import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/react';
import { MotionConfig } from 'framer-motion';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { ComponentType, ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import AppLayout from '@/Layouts/AppLayout';
import GuestLayout from '@/Layouts/GuestLayout';
import { registerServiceWorker, warmOfflinePages } from '@/lib/pwa';

const appName = import.meta.env.VITE_APP_NAME || 'Mami Bump';

type PageModule = { default: ComponentType & { layout?: (page: ReactNode) => ReactNode } };

/** Pages outside the main app shell (auth, onboarding, public notices) use the centered guest layout. */
const GUEST_PREFIXES = ['Auth/', 'Onboarding/', 'Welcome', 'Privacy/', 'Invitation/'];

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: async (name) => {
        const page = (await resolvePageComponent(
            `./Pages/${name}.tsx`,
            import.meta.glob('./Pages/**/*.tsx'),
        )) as PageModule;

        // Persistent layouts: the shell (nav, emergency button) survives page changes.
        if (!page.default.layout) {
            const Layout = GUEST_PREFIXES.some((p) => name.startsWith(p)) ? GuestLayout : AppLayout;
            page.default.layout = (node: ReactNode) => <Layout>{node}</Layout>;
        }

        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            // reducedMotion="user": framer-motion skips transform animations when the OS asks for less motion.
            <MotionConfig reducedMotion="user">
                <App {...props} />
            </MotionConfig>,
        );
        registerServiceWorker();

        // Pre-cache the offline pages once the user is signed in – including right after logging in,
        // which is an in-app navigation rather than a full page load.
        const warmIfSignedIn = (page: { props: unknown; version: string | null }) => {
            const shared = page.props as { auth?: { user?: unknown }; pregnancy?: unknown };
            if (shared.auth?.user && shared.pregnancy) warmOfflinePages(page.version ?? null);
        };
        warmIfSignedIn(props.initialPage);
        router.on('navigate', (event) => warmIfSignedIn(event.detail.page));
    },
    progress: {
        color: '#c2476b',
    },
});
