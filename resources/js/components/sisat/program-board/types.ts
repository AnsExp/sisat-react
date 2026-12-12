/** Configuration of the board (config/sisat_boards.php). */
export type ProgramBoardConfig = {
    /** Label of the participation: "Capacitados / convocados". */
    participation: string;
    /** Names offered when programming an activity. */
    suggestions: string[];
    /** Trainings: the execution also has its modality and effectiveness. */
    training: boolean;
};

/** "done" executed, "late" its month arrived without executing it, "planned". */
export type ProgramItemState = 'done' | 'late' | 'planned';

export type ProgramExecution = {
    date: string;
    participants: number;
    invited: number;
    /** Null outside the trainings and in executions without these data. */
    modality_label: string | null;
    evaluated: number | null;
    approved: number | null;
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
    evaluated: number;
    approved: number;
};

export type Program = {
    items: ProgramItem[];
    totals: ProgramTotals;
};
