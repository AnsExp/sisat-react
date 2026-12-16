import type { DateRange } from './vulnerability-dashboard';
import type { Document } from './document';
import type { Employee } from './employee';

export type AbsenceCause =
    | 'common_illness'
    | 'work_accident'
    | 'occupational_disease'
    | 'maternity_paternity'
    | 'personal_leave'
    | 'domestic_calamity'
    | 'unjustified';

export type AbsenceCauseOption = {
    value: AbsenceCause;
    label: string;
    /** Counts as absenteeism by medical cause. */
    is_medical: boolean;
};

export type Absence = {
    id: number;
    employee_id: number;
    starts_on: string;
    ends_on: string;
    /** Calendar days, both ends included. */
    days: number;
    cause: AbsenceCause;
    cause_label: string;
    is_medical: boolean;
    diagnosis_code: string | null;
    notes: string | null;
    employee?: Employee;
    documents?: Document[];
    created_at: string | null;
};

export type AbsenceFilters = {
    search: string | null;
    cause: AbsenceCause | null;
    from: string | null;
    to: string | null;
};

export type AbsenceDashboardStats = {
    summary: {
        absences: number;
        employees_absent: number;
        lost_days: number;
        medical_days: number;
        employees_total: number;
        period_days: number;
        /** Medical days lost over the calendar days of the staff, in %. */
        medical_rate: number | null;
    };
    causes: {
        cause: AbsenceCause;
        label: string;
        is_medical: boolean;
        absences: number;
        days: number;
    }[];
    trend: {
        granularity: 'month' | 'quarter' | 'year';
        buckets: {
            from: string;
            to: string;
            medical_days: number;
            other_days: number;
        }[];
    };
    workspaces: {
        name: string;
        absences: number;
        employees: number;
        days: number;
    }[];
    employees: {
        key: string;
        id_card: string;
        full_name: string;
        workspace: string | null;
        /** No longer works in the company. */
        dismissed: boolean;
        absences: number;
        days: number;
        medical_days: number;
    }[];
    diagnoses: { code: string; absences: number; days: number }[];
};

/** Summary and causes of one compared period of the absences dashboard. */
export type AbsenceDashboardPeriod = DateRange & {
    /** p1, p2... in order of start date. */
    key: string;
    summary: AbsenceDashboardStats['summary'];
    causes: AbsenceDashboardStats['causes'];
};

/** The compared periods and the full stats of the most recent one. */
export type AbsenceComparisonStats = {
    periods: AbsenceDashboardPeriod[];
    detail: AbsenceDashboardStats;
};
