import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "safety plans" activity of the "preventive actions" SISAT
 * module (literal 4.b): a step checklist over the significant risks the
 * user adds here.
 */
export default function SafetyPlans(props: StepChecklistPageProps) {
    return (
        <StepChecklistBoard
            {...props}
            description="Planes de seguridad de acuerdo con los riesgos laborales identificados."
            label="Riesgo significativo"
            summaryLabel="Riesgos"
            addText="Agregar riesgo"
            placeholder="Ej.: Trabajo en altura"
            emptyDescription="Usa «Agregar riesgo» para crear la lista."
        />
    );
}
