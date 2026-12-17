import type { Company } from './company';
import type { Document } from './document';
import type { Position } from './position';
import type { Workspace } from './workspace';

/**
 * Occupation of the International Standard Classification of Occupations.
 */
/** A group of the shared catalog of vulnerability groups. */
export type VulnerabilityGroup = {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    /** Employees of the current company in the group today. */
    employees_count?: number;
};

/** A vulnerability group an employee belongs to, in a period. */
export type EmployeeVulnerability = {
    id: number;
    employee_id: number;
    vulnerability_group_id: number;
    valid_from: string;
    /** Null while the condition has no end date. */
    valid_to: string | null;
    /** In force today: already started and not yet ended. */
    is_active: boolean;
    notes: string | null;
    vulnerability_group?: VulnerabilityGroup;
};

export type Ciuo = {
    id: number;
    code: string;
    title: string;
    level: number;
};

export type Gender = 'male' | 'female' | 'other';

export type WorkAptitude =
    | 'fit'
    | 'fit_under_observation'
    | 'fit_with_restrictions'
    | 'unfit';

/** FEMO filter of the employees list. */
export type FemoFilter = 'pending' | 'expired' | 'up_to_date' | 'expiring';

export type Laterality = 'right' | 'left' | 'both';

export type BloodType = 'O+' | 'O-' | 'A+' | 'A-' | 'B+' | 'B-' | 'AB+' | 'AB-';

export type Employee = {
    id: number;
    key: string;
    first_name: string;
    second_first_name: string | null;
    last_name: string;
    second_last_name: string | null;
    full_name: string;
    id_card: string;
    birthday: string | null;
    hired_at: string;
    /** Day the employee was dismissed; null while they work in the company. */
    fired_at: string | null;
    phone: string | null;
    email: string | null;
    gender: Gender | null;
    gender_label: string | null;
    /** Aptitude of the last FEMO evaluation; meaningless without one. */
    work_aptitude: WorkAptitude | null;
    work_aptitude_label: string | null;
    /** Only on lists and pages that load the last FEMO evaluation. */
    last_femo_at?: string | null;
    /** A year after the last FEMO evaluation. */
    next_femo_at?: string | null;
    /** The last FEMO evaluation is a year old or more, or there is none. */
    femo_pending?: boolean;
    company_id: number;
    workspace_id: number;
    position_id: number;
    ciuo_id: number | null;
    company?: Company;
    workspace?: Workspace;
    position?: Position;
    ciuo?: Ciuo | null;
    documents?: Document[];
    vulnerabilities?: EmployeeVulnerability[];
    /** Vulnerability in force today; null when the employee has none. */
    current_vulnerability?: EmployeeVulnerability | null;
    created_at: string | null;
    updated_at: string | null;
};

export type EmployeeSort = 'name' | 'id_card' | 'age' | 'created_at';

export type SortDirection = 'asc' | 'desc';

/**
 * Filters of the employees list, as the server applied them.
 */
export type EmployeeFilters = {
    search: string | null;
    workspace_id: number | null;
    position_id: number | null;
    gender: Gender | null;
    min_age: number | null;
    max_age: number | null;
    femo: FemoFilter | null;
    /** Months ahead for femo 'expiring' (1–12); null otherwise. */
    femo_months: number | null;
    /** Dismissed employees instead of the ones working (null). */
    status: 'dismissed' | null;
    sort: EmployeeSort;
    direction: SortDirection;
};
