import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "immunization program" activity of the "general health care"
 * SISAT module (literal 8.a): the vaccination of each exposed worker.
 */
export default function ImmunizationProgram(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Inmunización de los trabajadores expuestos, en coordinación con la Autoridad Sanitaria Nacional."
        />
    );
}
