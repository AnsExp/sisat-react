import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "occupational exams matrix" activity of the "information
 * analysis" SISAT module: a step checklist over the workspaces of the company.
 */
export default function OccupationalExamsMatrix(props: StepChecklistPageProps) {
    return (
        <StepChecklistBoard
            {...props}
            description="Matriz de exámenes ocupacionales de acuerdo con los riesgos laborales y el puesto de trabajo."
            label="Área"
            summaryLabel="Áreas"
            emptyDescription="La empresa no tiene áreas registradas."
        />
    );
}
