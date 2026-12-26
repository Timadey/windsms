import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { StrictMode, useEffect } from 'react';
import { createRoot } from 'react-dom/client';
import NavLoader from './components/nav-loader';
import { initializeTheme } from './hooks/use-appearance';
import { initializeInstantPages } from './lib/instant-pages';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

/** Fades out the first-load splash (partials/ws-splash) once the page is there. */
function SplashEnd() {
    useEffect(() => {
        const splash = document.getElementById('ws-splash');
        splash?.classList.add('is-done');
        setTimeout(() => splash?.remove(), 300);
    }, []);

    return null;
}

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.jsx`,
            import.meta.glob('./pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(
            <StrictMode>
                <App {...props} />
                <NavLoader />
                <SplashEnd />
            </StrictMode>,
        );
    },
    progress: false, // NavLoader takes its place
});

// This will set light / dark mode on load...
initializeTheme();
initializeInstantPages();
