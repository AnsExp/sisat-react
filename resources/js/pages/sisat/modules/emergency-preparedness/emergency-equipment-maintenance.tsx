import ScheduleBoard from '@/components/sisat/schedule-board/schedule-board';
import type { ScheduleBoardPageProps } from '@/components/sisat/schedule-board/schedule-board';

/**
 * Page of the "emergency equipment maintenance" activity of the "emergency
 * preparedness" SISAT module (literal 6.f): the schedule of inspections of
 * each equipment.
 */
export default function EmergencyEquipmentMaintenance(
    props: ScheduleBoardPageProps,
) {
    return (
        <ScheduleBoard
            {...props}
            description="Dotación, inspección y mantenimiento de instalaciones, equipos y vehículos de emergencia."
        />
    );
}
