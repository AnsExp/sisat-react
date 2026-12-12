export type VerificationState = 'none' | 'done' | 'late' | 'due' | 'future';

export type VerificationOutcome = 'conforming' | 'nonconforming';

export type ScheduleOption = { value: string; label: string };

/** Settings of the board, from config/sisat_boards.php. */
export type ScheduleBoardConfig = {
    /** What is verified: "Equipo", "Sistema"... */
    item: string;
    suggestions: string[];
    frequencies: ScheduleOption[];
    outcomes: ScheduleOption[];
};

export type Verification = {
    date: string;
    outcome: VerificationOutcome;
    outcome_label: string;
    findings: string | null;
    registered_at: string;
    document: { filename: string; sha256: string } | null;
};

export type ScheduleMonth = {
    /** YYYY-MM */
    month: string;
    state: VerificationState;
    verification: Verification | null;
};

export type ScheduleItem = {
    id: number;
    name: string;
    frequency_label: string;
    /** The 12 months of the year the board shows. */
    months: ScheduleMonth[];
};

export type Schedule = {
    items: ScheduleItem[];
    totals: {
        items: number;
        /** Items whose latest verification was conforming. */
        conforming: number;
        executed: number;
        due: number;
    };
};
