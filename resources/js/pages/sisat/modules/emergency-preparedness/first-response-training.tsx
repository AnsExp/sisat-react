import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "first response training" activity of the "emergency
 * preparedness" SISAT module (literal 6.d): the training of each worker.
 */
export default function FirstResponseTraining(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Entrenamiento de todo el personal en primera respuesta y primeros auxilios psicológicos."
        />
    );
}
