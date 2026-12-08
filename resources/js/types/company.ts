import type { CIIU } from './ciiu';
import type { Employee } from './employee';
import type { SisatResult } from './sisat-result';
import type { Workspace } from './workspace';

export type Company = {
    id: number;
    name: string;
    slug: string;
    ruc: string;
    address: string;
    email: string;
    ciiu_id: number;
    ciiu?: CIIU;
    workspaces?: Workspace[];
    employees?: Employee[];
    sisat_results?: SisatResult[];
    workspaces_count?: number;
    employees_count?: number;
    sisat_results_count?: number;
    created_at: string;
    updated_at: string;
};
