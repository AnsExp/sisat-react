import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "emergency preparedness" SISAT module: its progress and the
 * progress of each activity.
 */
export default function EmergencyPreparedness(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Planes, brigadas, equipos y simulacros para responder ante una emergencia."
        />
    );
}
