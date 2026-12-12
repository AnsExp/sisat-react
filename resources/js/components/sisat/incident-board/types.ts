import type { CaseWithEmployee } from '@/components/sisat/case-board/types';

/**
 * A case of a board of incidents: a work accident, an occupational disease
 * or an incident of an employee.
 */
export type WorkIncident = CaseWithEmployee & {
    work_incident: string | null;
    work_incident_label: string;
};
