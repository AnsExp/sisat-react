import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "periodic medical exam" activity of the "information
 * analysis" SISAT module (literal 2.2.d): the periodic exam of each worker.
 */
export default function PeriodicMedicalExam(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Evaluaciones médicas periódicas programadas y realizadas de cada trabajador."
            notice="Por ahora el registro es manual: todavía no se toma de las evaluaciones del FEMO."
        />
    );
}
