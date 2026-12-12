import ModuleSummary from '@/components/sisat/module-summary';
import type { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "communication and training" SISAT module: its progress and
 * the progress of each activity.
 */
export default function CommunicationTraining(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Comunicación de riesgos a los trabajadores y capacitación en seguridad y salud en el trabajo."
        />
    );
}
