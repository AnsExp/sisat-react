const shortMonthFormatter = new Intl.DateTimeFormat('es', { month: 'short' });

const longMonthFormatter = new Intl.DateTimeFormat('es', {
    month: 'long',
    year: 'numeric',
});

/** Local date of the first day of a month (YYYY-MM). */
function firstDay(month: string): Date {
    return new Date(`${month}-01T00:00:00`);
}

/** Short name of a month (YYYY-MM): "ene", "feb"... */
export function shortMonth(month: string): string {
    return shortMonthFormatter.format(firstDay(month));
}

/** Full name of a month (YYYY-MM): "enero de 2026". */
export function longMonth(month: string): string {
    return longMonthFormatter.format(firstDay(month));
}

/** Last day of a month (YYYY-MM), as YYYY-MM-DD. */
export function lastDay(month: string): string {
    const [year, number] = month.split('-').map(Number);

    return `${month}-${new Date(year, number, 0).getDate()}`;
}
