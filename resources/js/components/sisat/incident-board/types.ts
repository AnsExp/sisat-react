import type { BoardCase } from '@/components/sisat/case-board/types';

/** A type of case, as the select shows it. */
export type WorkIncidentTypeOption = {
    value: string;
    label: string;
};

/** An employee of the company that a case can be registered for. */
export type IncidentEmployee = {
    id: number;
    full_name: string;
};

/**
 * A case of a board of incidents: a work accident, an occupational disease
 * or an incident of an employee.
 */
export type WorkIncident = BoardCase & {
    work_incident: string | null;
    work_incident_label: string;
    description: string | null;
    /** Null when the employee no longer exists. */
    employee: IncidentEmployee | null;
};
