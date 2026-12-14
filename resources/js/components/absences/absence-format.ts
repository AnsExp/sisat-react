/** Calendar days between both dates (YYYY-MM-DD), both included. */
export function daysBetween(from: string, to: string): number {
    const start = Date.parse(`${from}T00:00:00Z`);
    const end = Date.parse(`${to}T00:00:00Z`);

    return Math.round((end - start) / 86_400_000) + 1;
}

export function formatDays(days: number): string {
    return days === 1 ? '1 día' : `${days} días`;
}
