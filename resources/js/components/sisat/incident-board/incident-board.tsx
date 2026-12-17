import type { ReactNode } from 'react';
import CaseBoardLayout from '@/components/sisat/case-board/case-board-layout';
import type { CasesPageProps } from '@/components/sisat/case-board/case-board-layout';
import type { CaseTypeOption } from '@/components/sisat/case-board/types';
import type { WorkIncident } from './types';

/** Props the server sends to every board of incidents (IncidentBoardData). */
export type IncidentBoardPageProps<TCase extends WorkIncident = WorkIncident> =
    CasesPageProps<TCase> & { work_incident_types: CaseTypeOption[] };

type IncidentBoardProps<TCase extends WorkIncident> = {
    page: IncidentBoardPageProps<TCase>;
    /** Text under the title: what the activity is about. */
    description: string;
    /** Title of the dialog that registers a case, and text of its button. */
    storeTitle: string;
    storeDescription: string;
    /** Indicators of the activity, under the totals of the stages. */
    indicators?: ReactNode;
    /** Extra content of a case, under its type and its worker. */
    renderExtra?: (incident: TCase) => ReactNode;
    /** Whether a case can move to its next stage; all can by default. */
    canAdvance?: (incident: TCase) => boolean;
    /** Other actions of a case, next to the button to advance it. */
    renderActions?: (incident: TCase) => ReactNode;
};

/** Whole page of a board of incidents: the cases of the employees. */
export default function IncidentBoard<TCase extends WorkIncident>(
    props: IncidentBoardProps<TCase>,
) {
    return (
        <CaseBoardLayout
            {...props}
            types={props.page.work_incident_types}
            typeField="work_incident"
            caseTypeLabel={(incident) => incident.work_incident_label}
            hasEmployee
            typeLabel="Tipo de incidente"
            dateLabel="Fecha del suceso"
        />
    );
}
