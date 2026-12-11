import ProgramBoard from '@/components/sisat/program-board/program-board';
import type { ProgramBoardPageProps } from '@/components/sisat/program-board/program-board';

/**
 * Page of the "health and safety training" activity of the "communication
 * and training" SISAT module (literal 3.b): the yearly program of internal
 * or external trainings and their execution.
 */
export default function HealthSafetyTraining(props: ProgramBoardPageProps) {
    return (
        <ProgramBoard
            {...props}
            description="Capacitación interna o externa dirigida al trabajador en materia de seguridad y salud en el trabajo."
        />
    );
}
