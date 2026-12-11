import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "exposure agents analysis" activity of the "information
 * analysis" SISAT module: a step checklist over the GES registered in the
 * "exposure groups identification" activity, which are not added here.
 */
export default function ExposureAgentsAnalysis(props: StepChecklistPageProps) {
    return (
        <StepChecklistBoard
            {...props}
            description="Análisis de los agentes de exposición: vías de entrada, tipos de exposición, valores límite permisibles y efectos adversos."
            label="GES"
            summaryLabel="GES"
            emptyDescription="Aún no hay GES. Regístralos en «Identificación del trabajador o grupos de exposición similar»."
        />
    );
}
