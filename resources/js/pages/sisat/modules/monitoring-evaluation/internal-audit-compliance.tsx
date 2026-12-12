import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "internal audit compliance" activity of the "monitoring and
 * evaluation" SISAT module (literal 10.e): a step checklist over the SISAT
 * components that apply to the company.
 */
export default function InternalAuditCompliance(props: StepChecklistPageProps) {
    return (
        <StepChecklistBoard
            {...props}
            description="Auditoría interna de cada componente SISAT que aplica a la empresa según su categoría."
            label="Componente"
            summaryLabel="Componentes"
            emptyDescription="Ningún componente SISAT aplica a la empresa con su categoría actual."
        />
    );
}
