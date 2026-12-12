import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "preventive actions" SISAT module: its progress and the
 * progress of each activity.
 */
export default function PreventiveActions(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Control de los riesgos laborales y planes de seguridad del centro de trabajo."
        />
    );
}
