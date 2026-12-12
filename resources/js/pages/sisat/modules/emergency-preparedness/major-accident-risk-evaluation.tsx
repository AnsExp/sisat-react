import DocumentBoard from '@/components/sisat/document-board/document-board';
import type { DocumentBoardPageProps } from '@/components/sisat/document-board/document-board';

/**
 * Page of the "major accident risk evaluation" activity of the "emergency
 * preparedness" SISAT module (literal 6.a): the analysis of threats and
 * vulnerabilities.
 */
export default function MajorAccidentRiskEvaluation(
    props: DocumentBoardPageProps,
) {
    return (
        <DocumentBoard
            {...props}
            description="Evaluación del riesgo de accidentes mayores y análisis de las amenazas y vulnerabilidades de la empresa."
        />
    );
}
