import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "PPE efficiency evaluation" activity of the "information
 * analysis" SISAT module: a step checklist over the PPE the user adds here.
 */
export default function PpeEfficiencyEvaluation(props: StepChecklistPageProps) {
    return (
        <StepChecklistBoard
            {...props}
            description="Evaluación y control de la eficacia de los equipos de protección personal y colectiva."
            label="EPP / protección"
            summaryLabel="Ítems"
            addText="Agregar EPP"
            fieldLabel="EPP / protección"
            placeholder="Ej.: Protector auditivo, Guardas de prensas"
            emptyDescription="Usa «Agregar EPP» para crear la lista."
            showSummary={false}
        />
    );
}
