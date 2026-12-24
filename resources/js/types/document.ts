export type Document = {
    id: number;
    key: string;
    /** Only for the types uploaded from the page of the employee. */
    type_label: string | null;
    filename: string;
    /** The date of the document or, without one, of the upload (YYYY-MM-DD). */
    date: string | null;
    created_at: string | null;
    updated_at: string | null;
};
