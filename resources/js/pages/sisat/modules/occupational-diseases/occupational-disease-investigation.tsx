import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "occupational disease investigation" activity of the
 * "occupational diseases" SISAT module (literal 7.d): suspected →
 * investigated → reported → qualified.
 */
export default function OccupationalDiseaseInvestigation(
    props: CaseBoardPageProps,
) {
    return (
        <CaseBoard
            {...props}
            description="Investigación, reporte y datos de las posibles enfermedades profesionales."
        />
    );
}
