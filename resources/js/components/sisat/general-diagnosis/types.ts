/** Type of an occupational exam, as App\Enums\EvaluationType. */
export type EvaluationType = 'income' | 'newspaper' | 'refound' | 'withdrawal';

export const evaluationTypeLabels: Record<EvaluationType, string> = {
    income: 'Ingreso',
    newspaper: 'Periódico',
    refound: 'Reintegro',
    withdrawal: 'Retiro',
};

/**
 * Diagnosis of an employee: current (exam less than a year old), expiring
 * (expires within 30 days) or missing (no exam or expired).
 */
export type DiagnosisStatus = 'current' | 'expiring' | 'missing';

/** An employee of the company with the state of their diagnosis. */
export type DiagnosedEmployee = {
    id: number;
    full_name: string;
    id_card: string;
    workspace: string;
    position: string;
    status: DiagnosisStatus;
};

/** A diagnosis document uploaded for an employee. */
export type DiagnosisDocument = {
    id: number;
    created_at: string;
    type: EvaluationType | null;
    filename: string;
    sha256: string;
};

/** Indicators of the activity. */
export type DiagnosisStats = {
    total: number;
    considered: number;
    diagnosed: number;
    undiagnosed: number;
    withdrawn: number;
    expiring: number;
};

/** Filter of the employees table. */
export type DiagnosisFilter = 'all' | 'diagnosed' | 'undiagnosed';
