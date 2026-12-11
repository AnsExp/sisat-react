/**
 * A stage of a board of cases (registered → classified → analyzed, ...),
 * in the order of the flow.
 */
export type BoardStage = {
    value: string;
    label: string;
    /** Name for the counts: "Registrados". */
    plural_label: string;
    /** Hint for the details written when a case reaches the stage. */
    detail_hint: string;
};

/** Evidence attached when a case reached a stage. */
export type StageDocument = {
    filename: string;
    sha256: string;
};

/** What happened when a case reached a stage. */
export type StageRecord = {
    reached_at: string;
    date: string | null;
    details: string | null;
    document: StageDocument | null;
};

/** A case of a board: its current stage and the stages it reached. */
export type BoardCase = {
    id: number;
    /** Date of the event, YYYY-MM-DD. */
    date: string | null;
    status: string;
    /** Every stage of the flow; null while the case has not reached it. */
    stages: Record<string, StageRecord | null>;
};

/** Cases that reached each stage, cumulatively, by stage value. */
export type StageTotals = Record<string, number>;
