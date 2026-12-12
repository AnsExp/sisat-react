import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "brigade recruitment and training" activity of the "emergency
 * preparedness" SISAT module (literal 6.e): a step checklist over the
 * brigades entered here.
 */
export default function BrigadeRecruitmentTraining(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Conformación, entrenamiento y evaluación técnica, médica y psicológica de las brigadas."
            label="Brigada"
            summaryLabel="Brigadas"
            addText="Agregar brigada"
            fieldLabel="Brigada"
            placeholder="Ej.: Primeros auxilios"
            emptyDescription="Agrega las brigadas que exige el plan de emergencia para dar seguimiento a cada una."
        />
    );
}
