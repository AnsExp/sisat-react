import IncidentBoard from '@/components/sisat/incident-board/incident-board';
import type { IncidentBoardPageProps } from '@/components/sisat/incident-board/incident-board';

/**
 * Page of the "data review" activity of the "guidance and planning" SISAT
 * module: a board with the cases of work accidents, occupational diseases
 * and incidents, one column per stage (registered → classified → analyzed).
 */
export default function DataReview(props: IncidentBoardPageProps) {
    return (
        <IncidentBoard
            page={props}
            description="Revisión de los datos disponibles de accidentes de trabajo, enfermedades ocupacionales e incidentes."
            storeTitle="Nuevo caso"
            storeDescription="Registra el accidente, la enfermedad ocupacional o el incidente de un trabajador."
        />
    );
}
