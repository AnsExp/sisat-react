import type { Gender } from './employee';

/**
 * Filters of the employees dashboard: they define the group of people the
 * summary and the charts are calculated for.
 */
export type EmployeeDashboardFilters = {
    workspace_id: number | null;
    position_id: number | null;
    gender: Gender | null;
    min_age: number | null;
    max_age: number | null;
    vulnerability_group_id: number | null;
};

export type VulnerabilityGroupOption = {
    id: number;
    name: string;
};

export type DashboardSegment = {
    key: string;
    label: string;
    employees: number;
};

export type EmployeeDashboardStats = {
    summary: {
        companyEmployees: number;
        employees: number;
        averageAge: number | null;
        women: number;
        men: number;
        vulnerable: number;
        withoutWorkspace: number;
    };
    byWorkspace: (DashboardSegment & { id: number | null })[];
    byPosition: (DashboardSegment & {
        id: number | null;
        workspaceId: number | null;
        workspace: string | null;
    })[];
    byGender: DashboardSegment[];
    byAgeGroup: (DashboardSegment & { min: number; max: number })[];
    byVulnerability: (DashboardSegment & { id: number })[];
};
