import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "monitoring and evaluation" SISAT module: its progress and the
 * progress of each activity.
 */
export default function MonitoringEvaluation(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Análisis, auditoría y mejora continua de la gestión de los SISAT."
        />
    );
}
