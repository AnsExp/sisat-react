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
    };
    vulnerability_groups: { slug: string; name: string; employees: number }[];
    workspaces: { name: string; employees: number }[];
    /** Employees by FEMO state today; the groups do not overlap. */
    femo: {
        pending: number;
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
        expiring_vulnerabilities: {
            key: string;
            full_name: string;
            group: string;
            valid_to: string;
        }[];
        expiring_vulnerabilities_total: number;
        pending_activities: {
            name: string;
            slug: string;
            module: string;
            module_slug: string;
        }[];
        pending_activities_total: number;
    };
};
