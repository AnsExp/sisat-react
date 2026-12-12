import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "records maintenance" SISAT module: its progress and the
 * progress of each activity.
 */
export default function RecordsMaintenance(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Registros de salud y seguridad que la empresa debe mantener completos, vigentes y disponibles."
        />
    );
}
