import type { RiskLevel } from './ciiu';

export type DashboardKpi = {
    key: string;
    title: string;
    value: string;
    hint: string;
};

export type ModuleComplianceItem = {
    module: string;
    completed: number;
};

export type IncidentsItem = {
    month: string;
    incidents: number;
    nearMisses: number;
};

export type RiskLevelItem = {
    level: RiskLevel;
    employees: number;
};

export type ExamsItem = {
    type: string;
    done: number;
    pending: number;
};
