import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "health care records" activity of the "records maintenance"
 * SISAT module (literal 9.b): a step checklist over the sample of health cares
 * that is audited.
 */
export default function HealthCareRecords(props: StepChecklistPageProps) {
    return (
        <StepChecklistBoard
            {...props}
            description="Revisión por muestreo de los registros de atenciones de salud."
            label="Atención (muestra)"
            summaryLabel="Atenciones"
            addText="Agregar atención"
            placeholder="Ej.: AT-0412 · 03/11"
            emptyDescription="Usa «Agregar atención» para armar la muestra por revisar."
        />
    );
}
