import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "work reintegration program" activity of the "information
 * analysis" SISAT module (literal 2.3.g): manager assigned → in rehabilitation → reintegrated → 6-month follow-up.
 */
export default function WorkReintegrationProgram(props: CaseBoardPageProps) {
    return (
        <CaseBoard
            {...props}
            description="Reinserción laboral de los trabajadores tras un accidente o una enfermedad."
        />
    );
}
