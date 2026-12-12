import StepChecklistBoard from '@/components/sisat/step-checklist/step-checklist-board';
import type { StepChecklistPageProps } from '@/components/sisat/step-checklist/step-checklist-board';

/**
 * Page of the "emergency and contingency plans" activity of the "emergency
 * preparedness" SISAT module (literal 6.b): a step checklist over the
 * workspaces of the company.
 */
export default function EmergencyContingencyPlans(
    props: StepChecklistPageProps,
) {
    return (
        <StepChecklistBoard
            {...props}
            description="Plan de emergencia y contingencia de cada centro de trabajo o área de la empresa."
            label="Centro / área"
            summaryLabel="Áreas"
            emptyDescription="La empresa no tiene áreas. Registra las áreas de la empresa para dar seguimiento a sus planes."
        />
    );
}
