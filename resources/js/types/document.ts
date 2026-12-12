export type Document = {
    id: number;
    // documentable_type: string;
    // documentable_id: number;
    key: string;
    filename: string;
    sha256: string;
    created_at: string | null;
    updated_at: string | null;
};
