import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "clinical findings analysis" activity of the "occupational
 * diseases" SISAT module (literal 7.b): detected → related to an exposure →
 * analyzed → conduct defined.
 */
export default function ClinicalFindingsAnalysis(props: CaseBoardPageProps) {
    return (
        <CaseBoard
            {...props}
            description="Análisis de los hallazgos clínicos asociados con exposiciones específicas."
        />
    );
}
