export type DocumentStage = 'draft' | 'review' | 'approved' | 'current';

export type DocumentStageStep = {
    value: DocumentStage;
    label: string;
    /** When the document reached the stage (ISO 8601); null if it has not. */
    reached_at: string | null;
};

export type DocumentContent = {
    key: string;
    label: string;
    is_checked: boolean;
};

export type DocumentVersion = {
    number: number;
    name: string;
    notes: string | null;
    uploaded_at: string;
    document: { filename: string; sha256: string };
};

export type DocumentLifecycle = {
    stage: DocumentStage;
    stages: DocumentStageStep[];
    /** Button to the next stage; null when the document is already current. */
    next: { label: string; is_allowed: boolean } | null;
    contents: DocumentContent[];
    /** Newest first. */
    versions: DocumentVersion[];
};
