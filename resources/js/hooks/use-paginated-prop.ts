import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

/**
 * Paginates a single Inertia prop through partial reloads.
 *
 * Only `propName` is requested from the server and only `pageName` changes in
 * the URL, so several paginated props on the same page stay independent.
 */
export function usePaginatedProp(propName: string, pageName: string) {
    const { url } = usePage();
    const [isLoading, setIsLoading] = useState(false);

    const pageUrl = (page: number): string => {
        const target = new URL(url, 'http://localhost');
        target.searchParams.set(pageName, String(page));

        return `${target.pathname}${target.search}`;
    };

    const goToPage = (page: number) => {
        router.reload({
            only: [propName],
            data: { [pageName]: page },
            onStart: () => setIsLoading(true),
            onFinish: () => setIsLoading(false),
        });
    };

    return { goToPage, pageUrl, isLoading };
}
