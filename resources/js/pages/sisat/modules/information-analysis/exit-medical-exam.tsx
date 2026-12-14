import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "exit medical exam" activity of the "information
 * analysis" SISAT module (literal 2.2.f): the exam of each worker who leaves the company.
 */
export default function ExitMedicalExam(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Evaluación médica de los trabajadores que se desvinculan de la empresa."
            notice="Por ahora el registro es manual: todavía no se toma de las evaluaciones del FEMO."
        />
    );
}
