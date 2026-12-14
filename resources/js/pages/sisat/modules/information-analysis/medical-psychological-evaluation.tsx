import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "medical psychological evaluation" activity of the "information
 * analysis" SISAT module (literal 2.2.b): the health certificate of each worker.
 */
export default function MedicalPsychologicalEvaluation(
    props: WorkersBoardPageProps,
) {
    return (
        <WorkersBoard
            {...props}
            description="Aptitud laboral y vigencia del certificado de salud en el trabajo de cada trabajador."
            notice="Por ahora el registro es manual: todavía no se toma de las evaluaciones del FEMO."
        />
    );
}
