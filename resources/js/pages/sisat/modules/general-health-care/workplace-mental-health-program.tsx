import ProgramBoard from '@/components/sisat/program-board/program-board';
import type { ProgramBoardPageProps } from '@/components/sisat/program-board/program-board';

/**
 * Page of the "workplace mental health program" activity of the "general
 * health care" SISAT module (literal 8.d): the yearly program of promotion
 * and prevention.
 */
export default function WorkplaceMentalHealthProgram(
    props: ProgramBoardPageProps,
) {
    return (
        <ProgramBoard
            {...props}
            description="Actividades de promoción y prevención para el cuidado de la salud mental en el trabajo."
        />
    );
}
