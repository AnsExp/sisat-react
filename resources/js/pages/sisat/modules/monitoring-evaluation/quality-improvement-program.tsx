import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "quality improvement program" activity of the "monitoring and
 * evaluation" SISAT module (literal 10.a): identified → planned → executed →
 * effectiveness verified.
 */
export default function QualityImprovementProgram(props: CaseBoardPageProps) {
    return (
        <CaseBoard
            {...props}
            description="Acciones de mejora continua de la calidad de los SISAT, desde que se identifican hasta que se verifica su eficacia."
        />
    );
}
