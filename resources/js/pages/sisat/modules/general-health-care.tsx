import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "general health care" SISAT module: its progress and the
 * progress of each activity.
 */
export default function GeneralHealthCare(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Inmunización, salud pública, atención primaria y salud mental de los trabajadores."
        />
    );
}
