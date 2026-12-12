import DiagnosisBoard from '@/components/sisat/general-diagnosis/diagnosis-board';
import type { DiagnosisPageProps } from '@/components/sisat/general-diagnosis/diagnosis-board';

/**
 * Page of the "general diagnosis" activity of the "guidance and planning"
 * SISAT module: the diagnosis of the health at work of each employee.
 */
export default function GeneralDiagnosis(props: DiagnosisPageProps) {
    return (
        <DiagnosisBoard
            {...props}
            description="Diagnóstico de salud en el trabajo de cada trabajador, con su historial de exámenes."
            diagnosisName="diagnóstico"
        />
    );
}
