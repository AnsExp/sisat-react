import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "management planning" activity of the "guidance and planning"
 * SISAT module: a board with the changes of the company, one column per
 * stage (requested → evaluated → measures defined → authorized).
 */
export default function ManagementPlanning(props: CaseBoardPageProps) {
    return (
        <CaseBoard
            {...props}
            description="Evaluación y autorización de los cambios antes de iniciarlos: actividades, métodos de trabajo, servicios, maquinaria, personal y sustancias."
        />
    );
}
