export type ComplianceStatus = 'completed' | 'in_progress' | 'pending';

export type ActivityCompliance = {
    id: number;
    name: string;
    slug: string;
    responsable: string | null;
    support: string | null;
    /** Percentage completed, 0 to 100. */
    progress: number;
    status: ComplianceStatus;
    /** What the user can do: only the staff in charge records. */
    access: 'record' | 'view' | 'locked';
};

export type ModuleCompliance = {
    id: number;
    name: string;
    slug: string;
    /** Average progress of the activities that apply, 0 to 100. */
    progress: number;
    status: ComplianceStatus;
    completed: number;
    /** Activities of the module that do not apply to the company. */
    notApplicable: number;
    activities: ActivityCompliance[];
};

export type SisatCompliance = {
    /** Global compliance of the company, 0 to 100. */
    progress: number;
    summary: {
        modules: number;
        completedModules: number;
        activities: number;
        completed: number;
        inProgress: number;
        pending: number;
        notApplicable: number;
    };
    modules: ModuleCompliance[];
};
