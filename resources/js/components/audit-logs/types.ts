/** One write to the database, as the audit log view receives it. */
export type AuditLog = {
    id: number;
    /** Null when the user was deleted. */
    user: string | null;
    table: string;
    table_label: string;
    record_id: number;
    action: "created" | "updated" | "deleted" | "restored";
    action_label: string;
    ip_address: string | null;
    agent: string | null;
    /** Null on create. */
    old_data: Record<string, unknown> | null;
    /** Null on delete. */
    new_data: Record<string, unknown> | null;
    created_at: string | null;
};

export type AuditFilterOption = { value: string; label: string };

export type AuditFilters = {
    user: string | null;
    table: string | null;
    action: string | null;
};
