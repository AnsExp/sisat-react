export type RiskLevel = 'low' | 'medium' | 'high';

export type CIIU = {
    id: number;
    code: string;
    description: string;
    level: RiskLevel | null;
    level_label: string | null;
    created_at: string | null;
    updated_at: string | null;
};
