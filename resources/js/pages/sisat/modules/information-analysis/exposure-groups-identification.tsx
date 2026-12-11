import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "exposure groups identification" activity of the "information
 * analysis" SISAT module: a step checklist over the GES the user adds here.
 */
export default function ExposureGroupsIdentification(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Identificación del trabajador o de los grupos de exposición similar (GES)."
            label="GES"
            summaryLabel="GES"
            addText="Agregar GES"
            fieldLabel="Grupo de exposición similar (GES)"
            placeholder="Ej.: GES 1 – Ruido y vibración (producción)"
            emptyDescription="Usa «Agregar GES» para crear la lista."
        />
    );
}
