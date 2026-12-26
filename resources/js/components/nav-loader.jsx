// NavLoader: shows a small windsms pill at the top during Inertia page changes, but only when a
// change takes longer than `delay` ms, and then keeps it up at least `minVisible` ms so it never flickers.
// Mount it once next to <App /> in app.jsx and set `progress: false` in createInertiaApp.
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import WindLoader from './wind-loader';

// Background requests (polling, router.reload with async, prefetch) don't show a loader.
const counts = (visit) => visit && !visit.prefetch && visit.showProgress !== false;

export default function NavLoader({ delay = 250, minVisible = 400 }) {
    const [on, setOn] = useState(false);

    useEffect(() => {
        let showTimer = null;
        let hideTimer = null;
        let shownAt = 0;

        const offStart = router.on('start', (event) => {
            if (!counts(event.detail.visit)) return;
            clearTimeout(hideTimer);
            if (shownAt || showTimer) return; // already showing or about to
            showTimer = setTimeout(() => {
                showTimer = null;
                shownAt = Date.now();
                setOn(true);
            }, delay);
        });

        // Inertia runs one page visit at a time: a new visit finishes (interrupts) the old one before
        // it starts, so "finish" here always belongs to the visit that showed the loader.
        const offFinish = router.on('finish', (event) => {
            if (!counts(event.detail.visit)) return;
            clearTimeout(showTimer);
            showTimer = null;
            if (!shownAt) return; // was fast: never shown
            const wait = Math.max(0, minVisible - (Date.now() - shownAt));
            hideTimer = setTimeout(() => {
                shownAt = 0;
                setOn(false);
            }, wait);
        });

        return () => {
            offStart();
            offFinish();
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
