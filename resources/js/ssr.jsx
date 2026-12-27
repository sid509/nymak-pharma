import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import { renderToString } from 'react-dom/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        resolve: (name) =>
            resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx')),
        setup: ({ App, props }) => <App {...props} />,
    }), {
        // Production and beta share one VPS; systemd assigns a distinct port to
        // each. Loopback-only: Laravel is the sole client of this renderer.
        port: Number(process.env.INERTIA_SSR_PORT || 13714),
        host: process.env.INERTIA_SSR_HOST || '127.0.0.1',
    }
);
