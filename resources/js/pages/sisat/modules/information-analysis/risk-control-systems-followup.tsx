import ScheduleBoard from '@/components/sisat/schedule-board/schedule-board';
import type { ScheduleBoardPageProps } from '@/components/sisat/schedule-board/schedule-board';

/**
 * Page of the "risk control systems followup" activity of the "information
 * analysis" SISAT module (literal 2.1.c): the schedule of verifications of each control system.
 */
export default function RiskControlSystemsFollowup(
    props: ScheduleBoardPageProps,
) {
    return (
        <ScheduleBoard
            {...props}
            description="Evaluación y seguimiento de los sistemas de control que eliminan o reducen la exposición a riesgos laborales."
        />
    );
}
