import { router } from '@inertiajs/react';

/**
 * Search answered by an optional prop of the current page: sends the term as
 * `param` and resolves with the `prop` the server returns.
 */
export function searchPageProp<T>(param: string, prop: string) {
    return (term: string, signal: AbortSignal): Promise<T[]> =>
        new Promise((resolve) => {
            let items: T[] = [];

            router.reload({
                data: { [param]: term },
                only: [prop],
                onCancelToken: (token) =>
                    signal.addEventListener('abort', () => token.cancel()),
                onSuccess: (page) => {
                    items = (page.props[prop] as T[] | undefined) ?? [];
                },
                onFinish: () => resolve(items),
            });
        });
}
