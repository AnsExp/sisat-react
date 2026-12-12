import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "compliance evidence records" activity of the "records
 * maintenance" SISAT module (literal 9.g): a step checklist over the
 * requirements entered here.
 */
export default function ComplianceEvidenceRecords(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Evidencia del cumplimiento de las políticas, programas y lineamientos de salud en el trabajo."
            label="Requisito"
            summaryLabel="Requisitos"
            addText="Agregar requisito"
            placeholder="Ej.: Matriz IPER"
            emptyDescription="Usa «Agregar requisito» para crear la lista de los que aplican a la empresa."
        />
    );
}
