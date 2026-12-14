import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "reintegration medical exam" activity of the "information
 * analysis" SISAT module (literal 2.2.e): the exam of each worker who returns after a health absence.
 */
export default function ReintegrationMedicalExam(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Evaluación médica de los trabajadores que retornan tras una ausencia por salud."
            notice="Por ahora el registro es manual: todavía no se toma de las evaluaciones del FEMO."
        />
    );
}
