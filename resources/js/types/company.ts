import type { CIIU } from './ciiu';
import type { Employee } from './employee';
import type { SisatResult } from './sisat-result';
import type { Workspace } from './workspace';

/** Legal representative of the company (metadata key "ceo"). */
export type CompanyCeo = {
    full_name: string;
    id_card: string;
    position: string;
    email: string | null;
    phone: string | null;
    /** YYYY-MM-DD */
    appointed_at: string | null;
};

export type Company = {
    id: number;
    name: string;
    slug: string;
    ruc: string;
    address: string;
    email: string;
    ciiu_id: number;
    ciiu?: CIIU;
    /** Sent only where the metadata is loaded; null when not registered. */
    ceo?: CompanyCeo | null;
    workspaces?: Workspace[];
    employees?: Employee[];
    sisat_results?: SisatResult[];
    workspaces_count?: number;
    employees_count?: number;
    sisat_results_count?: number;
    created_at: string;
    updated_at: string;
};
