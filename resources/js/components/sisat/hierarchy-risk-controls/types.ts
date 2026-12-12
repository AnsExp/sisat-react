export type ControlRiskLevel = 'moderate' | 'important' | 'intolerable';

/** From the most to the least effective. */
export type ControlHierarchy =
    | 'elimination'
    | 'substitution'
    | 'engineering'
    | 'administrative'
    | 'ppe';

export type ControlMeasureState = 'planned' | 'in_progress' | 'implemented';

export type ControlOption<T extends string> = { value: T; label: string };

export type ControlOptions = {
    levels: ControlOption<ControlRiskLevel>[];
    hierarchy: ControlOption<ControlHierarchy>[];
    states: ControlOption<ControlMeasureState>[];
};

export type ControlSuggestions = { hazards: string[]; measures: string[] };

export type ControlMeasure = {
    id: number;
    hazard: string;
    level: ControlRiskLevel;
    hierarchy: ControlHierarchy;
    measure: string;
    owner: string;
    /** Deadline, YYYY-MM-DD. */
    due: string;
    state: ControlMeasureState;
    /** Its deadline passed without implementing it. */
    is_overdue: boolean;
};

export type ControlPlan = {
    items: ControlMeasure[];
    by_hierarchy: Record<ControlHierarchy, number>;
    totals: {
        measures: number;
        implemented: number;
        /** Implemented in the three upper levels of the hierarchy. */
        upper: number;
        /** Measures whose deadline already arrived. */
        due: number;
        /** Of the due ones, implemented by their deadline. */
        on_time: number;
    };
};
