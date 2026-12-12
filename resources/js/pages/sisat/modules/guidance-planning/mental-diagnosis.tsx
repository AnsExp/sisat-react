import DiagnosisBoard from '@/components/sisat/general-diagnosis/diagnosis-board';
import type { DiagnosisPageProps } from '@/components/sisat/general-diagnosis/diagnosis-board';

/**
 * Page of the "mental diagnosis" activity of the "guidance and planning"
 * SISAT module: the diagnosis of the mental health of each employee.
 */
export default function MentalDiagnosis(props: DiagnosisPageProps) {
    return (
        <DiagnosisBoard
            {...props}
            description="Diagnóstico de salud mental de cada trabajador, con su historial de exámenes."
            diagnosisName="diagnóstico mental"
        />
    );
}
