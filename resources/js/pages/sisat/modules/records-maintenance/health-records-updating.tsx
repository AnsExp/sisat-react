import WorkersBoard from '@/components/sisat/workers-board/workers-board';
import type { WorkersBoardPageProps } from '@/components/sisat/workers-board/workers-board';

/**
 * Page of the "health records updating" activity of the "records maintenance"
 * SISAT module (literal 9.f): whether the health record of each worker is
 * complete.
 */
export default function HealthRecordsUpdating(props: WorkersBoardPageProps) {
    return (
        <WorkersBoard
            {...props}
            description="Estado del expediente de salud de cada trabajador: evaluaciones médicas y psicológicas y exámenes."
        />
    );
}
