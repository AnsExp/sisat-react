import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "workplace accidents" SISAT module: its progress and the
 * progress of each activity.
 */
export default function WorkplaceAccidents(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Investigación, reporte y seguimiento de los accidentes e incidentes de trabajo."
        />
    );
}
