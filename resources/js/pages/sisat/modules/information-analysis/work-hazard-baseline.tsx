import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "work hazard baseline" activity of the "information analysis"
 * SISAT module: a step checklist over the positions of the company, grouped
 * by workspace.
 */
export default function WorkHazardBaseline(props: StepChecklistPageProps) {
    return (
        <StepChecklistBoard
            {...props}
            description="Línea base de identificación de peligros, evaluación de riesgos y medidas de control."
            label="Puesto"
            summaryLabel="Puestos"
            emptyDescription="La empresa no tiene puestos. Registra áreas y cargos de la empresa para levantar la línea base."
        />
    );
}
