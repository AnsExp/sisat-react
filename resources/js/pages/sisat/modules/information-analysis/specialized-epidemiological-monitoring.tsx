import ProgramBoard from '@/components/sisat/program-board/program-board';
import type { ProgramBoardPageProps } from '@/components/sisat/program-board/program-board';

/**
 * Page of the "specialized epidemiological monitoring" activity of the "information
 * analysis" SISAT module (literal 2.3.f): the yearly program of specialized monitoring (PMEE).
 */
export default function SpecializedEpidemiologicalMonitoring(
    props: ProgramBoardPageProps,
) {
    return (
        <ProgramBoard
            {...props}
            description="Programas de monitoreo epidemiológico especializado (PMEE) del año y su ejecución."
        />
    );
}
