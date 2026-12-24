/**
 * Corner of the chart bars in pixels, taken from --radius so they follow the
 * theme like everything else (Recharts only takes numbers).
 */
function corner(): number {
    if (typeof window === 'undefined') {
        return 0;
    }

    const root = getComputedStyle(document.documentElement);
    const radius = parseFloat(root.getPropertyValue('--radius')) || 0;

    return Math.round(radius * parseFloat(root.fontSize) * 0.55);
}

/** Rounds only the end of a horizontal bar. */
export function barEndRight(): [number, number, number, number] {
    const radius = corner();

    return [0, radius, radius, 0];
}

/** Rounds only the top of a vertical bar. */
export function barEndTop(): [number, number, number, number] {
    const radius = corner();

    return [radius, radius, 0, 0];
}
