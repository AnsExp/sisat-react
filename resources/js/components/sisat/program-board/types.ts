/** Configuration of the board (config/sisat_boards.php). */
export type ProgramBoardConfig = {
    /** Label of the participation: "Capacitados / convocados". */
    participation: string;
    /** Names offered when programming an activity. */
    suggestions: string[];
};

/** "done" executed, "late" its month arrived without executing it, "planned". */
export type ProgramItemState = 'done' | 'late' | 'planned';

export type ProgramExecution = {
    date: string;
    participants: number;
    invited: number;
    document: { filename: string; sha256: string } | null;
};

/** An activity programmed in a month of the year. */
export type ProgramItem = {
    id: number;
    name: string;
    /** 1 to 12. */
    month: number;
    invited: number;
    state: ProgramItemState;
    execution: ProgramExecution | null;
};

export type ProgramTotals = {
    executed: number;
    /** Programmed until the current month. */
    due: number;
    participants: number;
    invited: number;
};

export type Program = {
    items: ProgramItem[];
    totals: ProgramTotals;
};
