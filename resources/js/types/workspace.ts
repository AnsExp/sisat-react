import type { Company } from './company';
import type { Employee } from './employee';
import type { Position } from './position';

export type Workspace = {
    id: number;
    name: string;
    company_id: number;
    company?: Company;
    positions?: Position[];
    employees?: Employee[];
    positions_count?: number;
    employees_count?: number;
    created_at: string | null;
    updated_at: string | null;
};
