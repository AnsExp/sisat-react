import ModuleSummary, { ModuleSummaryPageProps } from '@/components/sisat/module-summary';

/**
 * Page of the "Guidance and planning" SISAT module.
 *
 * Example: the server sends static data (App\Http\Sisat\GuidancePlanning).
 */
export default function GuidancePlanning(props: ModuleSummaryPageProps) {
    return (
        <ModuleSummary
            {...props}
            description="Diagnóstico de la situación y planificación."
        />
    );
}
