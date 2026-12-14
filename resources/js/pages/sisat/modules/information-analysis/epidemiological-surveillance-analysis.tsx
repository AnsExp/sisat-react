import ReportBoard from '@/components/sisat/report-board/report-board';
import type { ReportBoardPageProps } from '@/components/sisat/report-board/report-board';

/**
 * Page of the "epidemiological surveillance analysis" activity of the "information
 * analysis" SISAT module (literal 2.3.a): the surveillance report of each semester.
 */
export default function EpidemiologicalSurveillanceAnalysis(
    props: ReportBoardPageProps,
) {
    return (
        <ReportBoard
            {...props}
            description="Análisis de la vigilancia epidemiológica de la salud en el trabajo, por período."
        />
    );
}
