import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "non occupational factors exclusion" activity of the
 * "occupational diseases" SISAT module (literal 7.c): opened → factors
 * outside work reviewed → causality concluded.
 */
export default function NonOccupationalFactorsExclusion(
    props: CaseBoardPageProps,
) {
    return (
        <CaseBoard
            {...props}
            description="Revisión de los factores no ocupacionales como posibles causas de cada caso sospechoso de enfermedad profesional."
        />
    );
}
