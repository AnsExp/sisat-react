import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "occupational diseases" SISAT module: its progress and the
 * progress of each activity.
 */
export default function OccupationalDiseases(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Identificación, análisis, investigación y reporte de las posibles enfermedades profesionales."
        />
    );
}
