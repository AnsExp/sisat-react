import type { AbsenceDashboardStats } from './absence';

export type AccidentType =
    | 'accident_with_leave'
    | 'accident_without_leave'
    | 'incident';

export type DashboardStats = {
    employees: { total: number; new_this_month: number };
    sisat: {
        progress: number;
        modules: number;
        completed_modules: number;
        activities: number;
        completed: number;
        in_progress: number;
        pending: number;
    };
    modules: { name: string; slug: string; progress: number }[];
    absences: {
        year: number;
        lost_days: number;
        medical_rate: number | null;
        trend: AbsenceDashboardStats['trend'];
    };
    accidents: {
        types: { key: AccidentType; label: string }[];
        year: Record<AccidentType, number>;
        months: {
            from: string;
            to: string;
            counts: Record<AccidentType, number>;
        }[];
        /** Cases not closed yet, of any date, by type. */
        open: Record<AccidentType, number>;
    };
    /** Null when the user cannot read them. */
    vulnerability_groups:
        | { slug: string; name: string; employees: number }[]
        | null;
    workspaces: { name: string; employees: number }[];
    /** Employees by FEMO state today; the groups do not overlap. */
    femo: {
        /** Never evaluated. */
        pending: number;
        /** The last evaluation is a year old or more. */
        expired: number;
        expiring: number;
        up_to_date: number;
        expiring_months: number;
    };
    attention: {
        absent_today: {
            key: string;
            full_name: string;
            cause: string;
            ends_on: string;
        }[];
        absent_today_total: number;
        pending_activities: {
            name: string;
            slug: string;
            module: string;
            module_slug: string;
        }[];
        pending_activities_total: number;
    };
    /** Pending items with a deadline, the first ones of each kind. */
    pending: {
        items: PendingItem[];
        /** Without the kinds the user cannot read. */
        totals: Partial<Record<PendingKind, number>>;
        femo_months: number;
        vulnerability_days: number;
        ppe_days: number;
    };
};

export type PendingKind = 'iess_notice' | 'femo' | 'vulnerability' | 'ppe';

export type PendingItem = {
    kind: PendingKind;
    key: string;
    title: string;
    detail: string;
    /** Deadline, Y-m-d. */
    due: string;
    /** Date the detail refers to (accident, last evaluation), Y-m-d. */
    date: string | null;
    employee_key: string | null;
    module_slug: string | null;
    activity_slug: string | null;
};
