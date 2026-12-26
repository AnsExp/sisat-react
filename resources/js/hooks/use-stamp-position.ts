import { useSyncExternalStore } from 'react';
import type { StampPosition } from '@/lib/electronic-signature/stamp-placement';

const STORAGE_KEY = 'signature-stamp-place';

/** The lower right corner. */
const DEFAULT_POSITION: StampPosition = { x: 1, y: 0 };

const listeners = new Set<() => void>();

const subscribe = (callback: () => void) => {
    listeners.add(callback);

    return () => listeners.delete(callback);
};

const isFraction = (value: unknown): value is number =>
    typeof value === 'number' && value >= 0 && value <= 1;

function parsePosition(stored: string | null): StampPosition {
    try {
        const { x, y } = JSON.parse(stored ?? '{}') as Partial<StampPosition>;

        return isFraction(x) && isFraction(y) ? { x, y } : DEFAULT_POSITION;
    } catch {
        return DEFAULT_POSITION;
    }
}

function updatePosition(position: StampPosition): void {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(position));
    listeners.forEach((listener) => listener());
}

/**
 * The position of the stamp, remembered in this browser. The page is drawn
 * first in the server, which does not know it and uses the default one.
 */
export function useStampPosition() {
    const stored = useSyncExternalStore(
        subscribe,
        () => localStorage.getItem(STORAGE_KEY),
        () => null,
    );

    return [parsePosition(stored), updatePosition] as const;
}
