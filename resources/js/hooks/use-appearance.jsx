import { update } from '@/routes/appearance';
import { router } from '@inertiajs/react';
import { useState } from 'react';

// app.blade.php puts the saved choice on <html> and sets the first colours, before
// anything is drawn. From there on this file keeps them right.
const root = document.documentElement;
const phoneIsDark = window.matchMedia('(prefers-color-scheme: dark)');

const paint = () => {
    const { appearance } = root.dataset;
    root.classList.toggle('dark', appearance === 'dark' || (appearance === 'system' && phoneIsDark.matches));
};

/** Follows the phone when it changes over, at sunset for example. */
export function initializeTheme() {
    phoneIsDark.addEventListener('change', paint);
}

export function useAppearance() {
    const [appearance, setAppearance] = useState(root.dataset.appearance);

    const choose = (value) => {
        root.dataset.appearance = value;
        paint();
        setAppearance(value);
        // Saved by the server, because iPhones forget cookies set by a script after a week.
        router.put(update().url, { appearance: value }, { preserveScroll: true, preserveState: true, showProgress: false });
    };

    return [appearance, choose];
}
