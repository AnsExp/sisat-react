import type { Company } from './company';
import type { Document } from './document';
import type { Position } from './position';
import type { Workspace } from './workspace';

export type Gender = 'male' | 'female' | 'other';

export type Employee = {
    id: number;
    first_name: string;
    second_first_name: string | null;
    last_name: string;
    second_last_name: string | null;
    full_name: string;
    id_card: string;
    birthday: string | null;
    phone: string | null;
    email: string | null;
    gender: Gender | null;
    gender_label: string | null;
    company_id: number;
    workspace_id: number;
    position_id: number;
    company?: Company;
    workspace?: Workspace;
    position?: Position;
    documents?: Document[];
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
    sort: EmployeeSort;
    direction: SortDirection;
};
