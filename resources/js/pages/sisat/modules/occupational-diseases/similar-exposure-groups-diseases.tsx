import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "similar exposure groups diseases" activity of the
 * "occupational diseases" SISAT module (literal 7.a): a step checklist over
 * the GES registered in the "exposure groups identification" activity, which
 * are not added here.
 */
export default function SimilarExposureGroupsDiseases(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Grupos de exposición similar expuestos a agentes etiológicos que pueden causar enfermedades profesionales."
            label="GES"
            summaryLabel="GES"
            emptyDescription="Aún no hay GES. Regístralos en «Identificación del trabajador o grupos de exposición similar»."
        />
    );
}
