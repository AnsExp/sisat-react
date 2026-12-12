import DiagnosisBoard from '@/components/sisat/general-diagnosis/diagnosis-board';
import type { DiagnosisPageProps } from '@/components/sisat/general-diagnosis/diagnosis-board';

/**
 * Page of the "physical diagnosis" activity of the "guidance and planning"
 * SISAT module: the diagnosis of the physical health of each employee.
 */
export default function PhysicalDiagnosis(props: DiagnosisPageProps) {
    return (
        <DiagnosisBoard
            {...props}
            description="Diagnóstico de salud física de cada trabajador, con su historial de exámenes."
            diagnosisName="diagnóstico físico"
        />
    );
}
