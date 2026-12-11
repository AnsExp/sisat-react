import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "risk communication to the worker" activity of the
 * "communication and training" SISAT module (literal 3.a): one record per
 * employee with the signed risk sheet and the delivered results.
 */
export default function RiskCommunicationWorker(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Comunicación al trabajador sobre los posibles efectos en la salud de los riesgos de su puesto."
        />
    );
}
