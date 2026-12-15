import { usePage } from '@inertiajs/react';

/**
 * Whether the user can do something in the current company, by the name of
 * the permission ('read.users'). It only decides what the view shows: the
 * server checks the permission again on every request.
 */
export function useCan(): (permission: string) => boolean {
    const { auth } = usePage().props;

    return (permission: string) => auth.permissions.includes(permission);
}
