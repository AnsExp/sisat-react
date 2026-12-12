import ProgramBoard from '@/components/sisat/program-board/program-board';
import type { ProgramBoardPageProps } from '@/components/sisat/program-board/program-board';

/**
 * Page of the "occupational epidemiological research" activity of the
 * "monitoring and evaluation" SISAT module (literal 10.c): the yearly program
 * of studies.
 */
export default function OccupationalEpidemiologicalResearch(
    props: ProgramBoardPageProps,
) {
    return (
        <ProgramBoard
            {...props}
            description="Estudios e investigaciones epidemiológicas planificados en el año y su ejecución."
        />
    );
}
