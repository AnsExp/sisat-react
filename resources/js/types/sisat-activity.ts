import type { Document } from './document';
import type { SisatModule } from './sisat-module';
import type { SisatResult } from './sisat-result';

export type WorkStaff = 'profesional_medical' | 'security_monitor';

export type SisatActivity = {
    id: number;
    name: string;
    slug: string;
    responsable: WorkStaff | null;
    responsable_label: string | null;
    support: WorkStaff | null;
    support_label: string | null;
    rules: Record<string, unknown> | null;
    sisat_module_id: number;
    module?: SisatModule;
    results?: SisatResult[];
    documents?: Document[];
    results_count?: number;
    created_at: string | null;
    updated_at: string | null;
};
