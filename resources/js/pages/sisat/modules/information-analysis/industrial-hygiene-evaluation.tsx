import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "industrial hygiene evaluation" activity of the "information
 * analysis" SISAT module: a step checklist over the agents the user adds here.
 */
export default function IndustrialHygieneEvaluation(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Evaluación de higiene del trabajo y seguimiento de las medidas de control."
            label="Agente"
            summaryLabel="Agentes"
            addText="Agregar agente"
            fieldLabel="Agente"
            placeholder="Ej.: Ruido, Sílice cristalina, Humos de soldadura"
            emptyDescription="Usa «Agregar agente» para crear la lista."
        />
    );
}
