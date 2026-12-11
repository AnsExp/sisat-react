const dateFormatter = new Intl.DateTimeFormat('es', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
});

const dateTimeFormatter = new Intl.DateTimeFormat('es', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

/**
 * Formats a date only value (YYYY-MM-DD) as a local date, so it does not
 * move a day back in time zones behind UTC.
 */
export function formatCaseDate(value: string | null): string {
    return value ? dateFormatter.format(new Date(`${value}T00:00:00`)) : '—';
}

/** Formats the moment a case reached a stage (ISO 8601). */
export function formatReachedAt(value: string): string {
    return dateTimeFormatter.format(new Date(value));
}

/** Today in the local time zone, as YYYY-MM-DD, for the date inputs. */
export function today(): string {
    return new Date().toLocaleDateString('en-CA');
}
