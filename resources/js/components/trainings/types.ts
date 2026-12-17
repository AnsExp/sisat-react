/** An option of a select sent by the server: value and label. */
export type TrainingOption = { value: string; label: string };

/** "done" executed, "late" its month arrived without executing it, "planned". */
export type TrainingState = "done" | "late" | "planned";

/** A training of the yearly program and, once given, its execution. */
export type Training = {
    id: number;
    activity: string;
    year: number;
    /** Value of the Month enum: "january"... */
    month: string;
    month_label: string;
    called: number;
    state: TrainingState;
    /** Y-m-d; the rest of the execution is null while it is not executed. */
    executed_at: string | null;
    mode: string | null;
    mode_label: string | null;
    participants: number | null;
    evaluated: number | null;
    approved: number | null;
    /** Evidences, the most recent first. */
    documents: { filename: string; sha256: string }[];
};

export type TrainingTotals = {
    executed: number;
    /** Programmed until the current month. */
    due: number;
    participants: number;
    called: number;
    evaluated: number;
    approved: number;
};

export type TrainingProgram = {
    items: Training[];
    totals: TrainingTotals;
};
