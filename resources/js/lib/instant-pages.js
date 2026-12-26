import { router } from '@inertiajs/react';

/** Older than this, a page fetched ahead of time is refreshed once shown. */
const FRESH_FOR = 3000;

/**
 * Pages fetched ahead of time open at once. These two rules keep them honest:
 * anything saved throws them all away, and one that has been waiting a while
 * is quietly brought up to date after it opens.
 */
export function initializeInstantPages() {
    const fetchedAt = new Map();

    router.on('prefetched', ({ detail }) => {
        fetchedAt.set(detail.visit.url.pathname + detail.visit.url.search, Date.now());
    });

    router.on('finish', ({ detail }) => {
        if (detail.visit.method === 'get') return;
        fetchedAt.clear();
        router.flushAll();
    });

    router.on('navigate', ({ detail }) => {
        const { url } = detail.page;
        const at = fetchedAt.get(url);
        if (!at) return;

        fetchedAt.delete(url);
        router.flush(url);
        if (Date.now() - at > FRESH_FOR) router.reload({ showProgress: false });
    });
}
