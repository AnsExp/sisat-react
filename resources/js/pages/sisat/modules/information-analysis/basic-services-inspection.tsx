import ScheduleBoard from '@/components/sisat/schedule-board/schedule-board';
import type { ScheduleBoardPageProps } from '@/components/sisat/schedule-board/schedule-board';

/**
 * Page of the "basic services inspection" activity of the "information
 * analysis" SISAT module (literal 2.1.e): the schedule of inspections of each service.
 */
export default function BasicServicesInspection(props: ScheduleBoardPageProps) {
    return (
        <ScheduleBoard
            {...props}
            description="Inspección y seguimiento de los servicios de alimentación, hospedaje e instalaciones sanitarias."
        />
    );
}
