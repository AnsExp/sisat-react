const dateTimeFormatter = new Intl.DateTimeFormat("es", {
    dateStyle: "medium",
    timeStyle: "short",
});

/** Date and time of an entry of the log, e.g. "17 dic 2026, 15:42". */
export function formatDateTime(value: string | null): string {
    return value ? dateTimeFormatter.format(new Date(value)) : "—";
}
