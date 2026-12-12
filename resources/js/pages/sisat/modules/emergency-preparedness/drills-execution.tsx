import ProgramBoard from '@/components/sisat/program-board/program-board';
import type { ProgramBoardPageProps } from '@/components/sisat/program-board/program-board';

/**
 * Page of the "drills execution" activity of the "emergency preparedness"
 * SISAT module (literal 6.g): the yearly program of drills.
 */
export default function DrillsExecution(props: ProgramBoardPageProps) {
    return (
        <ProgramBoard
            {...props}
            description="Simulacros programados en el año y su ejecución; se exige al menos uno al año."
        />
    );
}
