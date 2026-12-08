import type { SisatActivity } from './sisat-activity';

export type SisatModule = {
    id: number;
    name: string;
    slug: string;
    activities?: SisatActivity[];
    activities_count?: number;
    created_at: string | null;
    updated_at: string | null;
};
