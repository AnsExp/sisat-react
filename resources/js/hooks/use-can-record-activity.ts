import { usePage } from '@inertiajs/react';
import { useCan } from '@/hooks/use-can';
import type { SisatActivity } from '@/types';

/**
 * Whether the user can record results in the SISAT activity of the page: it
 * depends on the staff in charge of it, the same rule as SisatRequest. False
 * in the pages without an activity.
 */
export function useCanRecordActivity(): boolean {
    const can = useCan();
    const { activity } = usePage<{ activity?: SisatActivity }>().props;

    if (!activity) {
        return false;
    }

    return can(
        activity.responsable === 'profesional_medical'
            ? 'update.sisat-medical'
            : 'update.sisat-security',
    );
}
