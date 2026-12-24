import type { Employee } from './employee';

export type DispensaryCareType =
    | 'morbidity'
    | 'follow_up'
    | 'emergency'
    | 'work_accident'
    | 'other';

export type DispensaryCareDisposition =
    | 'return_to_work'
    | 'return_with_restrictions'
    | 'medical_rest'
    | 'referred';

export type DispensaryOption<T extends string> = { value: T; label: string };

export type VitalSigns = {
    temperature: number;
    blood_pressure: string;
    heart_rate: number;
    respiratory_rate: number;
    oxygen_saturation: number;
};

/** Copy of a medication as it was when it was handed out. */
export type DispensedMedication = {
    medical_kit_id: number;
    medication: string;
    presentation: string;
    unit: string;
    quantity: number;
};

export type DispensaryCare = {
    id: number;
    date: string;
    type: DispensaryCareType;
    type_label: string;
    reason: string;
    evaluation_physical: string;
    instructions: string | null;
    medications: DispensedMedication[];
    disposition: DispensaryCareDisposition;
    disposition_label: string;
    next_date: string | null;
    employee: Employee;
    diagnosis: { code: string; description: string };
    vital_signs: VitalSigns;
};

export type DispensaryCareFilters = {
    search: string | null;
    type: DispensaryCareType | null;
    from: string | null;
    to: string | null;
};

/** What the dispensary attended in a period. */
export type DispensaryDashboardStats = {
    summary: {
        cares: number;
        employees_seen: number;
        employees_total: number;
        work_accidents: number;
        medical_rests: number;
        referrals: number;
    };
    trend: {
        granularity: 'day' | 'month' | 'quarter' | 'year';
        buckets: { from: string; to: string; cares: number }[];
    };
    types: { value: DispensaryCareType; label: string; cares: number }[];
    dispositions: {
        value: DispensaryCareDisposition;
        label: string;
        cares: number;
    }[];
    diagnoses: {
        code: string;
        description: string;
        cares: number;
        employees: number;
    }[];
    workspaces: { name: string; cares: number; employees: number }[];
    medications: {
        name: string;
        unit: string;
        cares: number;
        quantity: number;
    }[];
    employees: {
        key: string;
        id_card: string;
        full_name: string;
        workspace: string | null;
        /** No longer works in the company. */
        dismissed: boolean;
        cares: number;
    }[];
};
