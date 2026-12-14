import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "preemployment medical exam" activity of the "information
 * analysis" SISAT module (literal 2.2.c): the exam of each new worker before starting.
 */
export default function PreemploymentMedicalExam(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Evaluación médica de los trabajadores que ingresan, antes del inicio de sus labores."
            notice="Por ahora el registro es manual: todavía no se toma de las evaluaciones del FEMO."
        />
    );
}
