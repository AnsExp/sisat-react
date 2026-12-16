export type HazardRiskLevel =
    | 'trivial'
    | 'tolerable'
    | 'moderate'
    | 'important'
    | 'intolerable';

export type Probability = 'low' | 'medium' | 'high';

export type HazardConsequence =
    | 'slightly_harmful'
    | 'harmful'
    | 'extremely_harmful';

export type HazardStatus = 'pending' | 'in_progress' | 'controlled';

export type RiskMatrixOption<T extends string = string> = {
    value: T;
    label: string;
};

export type HazardRiskLevelOption = RiskMatrixOption<HazardRiskLevel> & {
    /** What the INSHT method asks for at this level. */
    action: string;
};

export type HazardControl = {
    type: string;
    type_label: string;
    description: string;
};

export type Hazard = {
    id: number;
    risk_matrix_id: number;
    workspace_id: number | null;
    workspace_name: string | null;
    position_id: number | null;
    position_name: string | null;
    process: string | null;
    hazard_type: string;
    hazard_type_label: string;
    risk_factor: string;
    description: string;
    exposed_workers: number;
    probability: Probability;
    consequence: HazardConsequence;
    risk_level: HazardRiskLevel;
    risk_level_label: string;
    controls: HazardControl[];
    responsible: string | null;
    target_date: string | null;
    status: HazardStatus;
    status_label: string;
};

export type RiskMatrix = {
    id: number;
    version: string;
    evaluated_on: string;
    review_on: string | null;
    notes: string | null;
    /** Only the latest version of the company can be changed. */
    is_latest: boolean;
    hazards_count?: number;
    hazards?: Hazard[];
    /** Hazards of the version by risk level (list of versions). */
    levels?: Record<HazardRiskLevel, number>;
    created_at: string | null;
};

export type RiskMatrixWorkspace = {
    id: number;
    name: string;
    positions: { id: number; name: string }[];
};

export type RiskMatrixOptions = {
    hazard_types: RiskMatrixOption[];
    probabilities: RiskMatrixOption<Probability>[];
    consequences: RiskMatrixOption<HazardConsequence>[];
    levels: HazardRiskLevelOption[];
    controls: RiskMatrixOption[];
    statuses: RiskMatrixOption<HazardStatus>[];
};
