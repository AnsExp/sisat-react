import type { Company } from './company';
import type { SisatActivity } from './sisat-activity';

export type SisatResult = {
    id: number;
    company_id: number;
    sisat_activity_id: number;
    results: Record<string, unknown> | null;
    company?: Company;
    activity?: SisatActivity;
    created_at: string | null;
    updated_at: string | null;
};
