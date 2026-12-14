import ProgramBoard from '@/components/sisat/program-board/program-board';
import type { ProgramBoardPageProps } from '@/components/sisat/program-board/program-board';

/**
 * Page of the "health promotion evaluation" activity of the "information
 * analysis" SISAT module (literal 2.3.d): the yearly program of health promotion.
 */
export default function HealthPromotionEvaluation(
    props: ProgramBoardPageProps,
) {
    return (
        <ProgramBoard
            {...props}
            description="Medidas de promoción de la salud y prevención de enfermedades programadas en el año y su ejecución."
        />
    );
}
