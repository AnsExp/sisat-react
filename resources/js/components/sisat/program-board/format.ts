/** Name of a month (1 to 12) with a capital letter: "Enero". */
export function monthName(month: number): string {
    const name = new Intl.DateTimeFormat('es-EC', { month: 'long' }).format(
        new Date(2000, month - 1, 1),
    );

    return name.charAt(0).toUpperCase() + name.slice(1);
}

/** "8 / 10 (80 %)", or "8 / 0" when nobody was invited. */
export function participation(participants: number, invited: number): string {
    const ratio =
        invited > 0 ? ` (${Math.round((participants / invited) * 100)} %)` : '';

    return `${participants} / ${invited}${ratio}`;
}
