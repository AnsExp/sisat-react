/** A step of a checklist, in the order it is checked. */
export type ChecklistStep = {
    value: string;
    label: string;
    /** Name for the counts: "Con puestos definidos". */
    plural_label: string;
};

/** A document that proves a step of an item. */
export type ChecklistEvidence = {
    step: string;
    filename: string;
    sha256: string;
};

/** An item of the board (a GES, an agent, a position...) and its steps. */
export type ChecklistItem = {
    /** Id of the record of the item. */
    id: number;
    name: string;
    /** Heading the item is listed under, such as the workspace of a position. */
    group: string | null;
    /** When each step was checked (ISO 8601); null while it is unchecked. */
    stages: Record<string, string | null>;
    evidences: ChecklistEvidence[];
};

/** How many items reached each step, cumulatively. */
export type ChecklistTotals = {
    items: number;
    steps: Record<string, number>;
};

export type Checklist = {
    totals: ChecklistTotals;
    items: ChecklistItem[];
};
