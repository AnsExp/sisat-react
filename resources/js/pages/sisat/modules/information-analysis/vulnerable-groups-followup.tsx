import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "vulnerable groups followup" activity of the "information
 * analysis" SISAT module (literal 2.3.e): the follow-up of each worker of a priority group.
 */
export default function VulnerableGroupsFollowup(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Identificación y seguimiento de los trabajadores de grupos prioritarios y en condición de vulnerabilidad."
        />
    );
}
