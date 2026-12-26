// NavLoader: shows a small windsms pill at the top during Inertia page changes, but only when a
// change takes longer than `delay` ms, and then keeps it up at least `minVisible` ms so it never flickers.
// Mounted once next to <App /> in app.jsx, in place of Inertia's own progress bar.
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import WindLoader from './wind-loader';

// Background requests (polling, router.reload with async, prefetch) don't show a loader.
// Neither do forms: the button that was pressed has its own.
const counts = (visit) => visit.method === 'get' && !visit.prefetch && visit.showProgress !== false;
const keyOf = (visit) => `${visit.method} ${visit.url.href}`;

export default function NavLoader({ delay = 250, minVisible = 400 }) {
    const [on, setOn] = useState(false);

    useEffect(() => {
        let waitingFor = null;
        let showTimer = null;
        let hideTimer = null;
        let shownAt = 0;

        const begin = ({ detail: { visit } }) => {
            if (!counts(visit)) return;
            waitingFor = keyOf(visit);
            clearTimeout(hideTimer);
            if (shownAt || showTimer) return; // already showing or about to
            showTimer = setTimeout(() => {
                showTimer = null;
                shownAt = Date.now();
                setOn(true);
            }, delay);
        };
        const end = () => {
            waitingFor = null;
            clearTimeout(showTimer);
            showTimer = null;
            if (!shownAt) return; // was fast: never shown
            clearTimeout(hideTimer);
            hideTimer = setTimeout(
                () => {
                    shownAt = 0;
                    setOn(false);
                },
                Math.max(0, minVisible - (Date.now() - shownAt)),
            );
        };

        const stops = [
            // "start" alone is not enough: opening a page that is still being fetched ahead of time
            // waits for that request, and Inertia sends "before" but no "start" for it.
            router.on('before', begin),
            router.on('start', begin),
            // A new visit interrupts the old one, whose "finish" must not hide the new one's loader.
            // The fetch-ahead request finishes under the same address, whether it worked or not.
            router.on('finish', ({ detail: { visit } }) => keyOf(visit) === waitingFor && end()),
            // Pages already fetched open without any request, so without a "finish".
            router.on('navigate', end),
        ];

        return () => {
            stops.forEach((stop) => stop());
            clearTimeout(showTimer);
            clearTimeout(hideTimer);
        };
    }, [delay, minVisible]);

    return (
        <div className={`wl-nav${on ? ' is-on' : ''}`} aria-hidden={!on}>
            <WindLoader variant="breeze" size={16} />
            Loading
        </div>
    );
}
