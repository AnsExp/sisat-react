import ReportBoard from '@/components/sisat/report-board/report-board';
import type { ReportBoardPageProps } from '@/components/sisat/report-board/report-board';

/**
 * Page of the "epidemiological findings report" activity of the "information
 * analysis" SISAT module (literal 2.3.h): the findings report delivered to the employer.
 */
export default function EpidemiologicalFindingsReport(
    props: ReportBoardPageProps,
) {
    return (
        <ReportBoard
            {...props}
            description="Informe al empleador con los hallazgos y resultados agregados de las evaluaciones de salud."
        />
    );
}
