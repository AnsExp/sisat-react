export type ReportSection = {
    key: string;
    label: string;
    is_done: boolean;
};

export type Report = {
    id: number;
    /** "2026 – semestre 1", "Informe 2026"... */
    period: string;
    sections: ReportSection[];
    /** Null while the report is being written. */
    issued: {
        date: string;
        to: string;
        document: { filename: string; sha256: string } | null;
    } | null;
};
