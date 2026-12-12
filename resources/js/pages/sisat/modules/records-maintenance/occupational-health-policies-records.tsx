import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "occupational health policies records" activity of the "records
 * maintenance" SISAT module (literal 9.a): a step checklist over the
 * documents entered here.
 */
export default function OccupationalHealthPoliciesRecords(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Políticas, programas y lineamientos de salud en el trabajo, documentados y vigentes."
            label="Documento"
            summaryLabel="Documentos"
            addText="Agregar documento"
            placeholder="Ej.: Política de salud en el trabajo"
            emptyDescription="Usa «Agregar documento» para crear el listado maestro."
        />
    );
}
