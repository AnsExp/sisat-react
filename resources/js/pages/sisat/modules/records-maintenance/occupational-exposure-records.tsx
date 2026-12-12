import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "occupational exposure records" activity of the "records
 * maintenance" SISAT module (literal 9.c): a step checklist over the GES
 * registered in the "exposure groups identification" activity.
 */
export default function OccupationalExposureRecords(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Registro de las exposiciones ocupacionales detectadas, medidas y evaluadas."
            label="GES"
            summaryLabel="GES"
            emptyDescription="Aún no hay GES. Regístralos en «Identificación del trabajador o grupos de exposición similar»."
        />
    );
}
