import ReportBoard from '@/components/sisat/report-board/report-board';
import type { ReportBoardPageProps } from '@/components/sisat/report-board/report-board';

/**
 * Page of the "trends and indicators analysis" activity of the "monitoring
 * and evaluation" SISAT module (literal 10.d): the report of each semester.
 */
export default function TrendsIndicatorsAnalysis(props: ReportBoardPageProps) {
    return (
        <ReportBoard
            {...props}
            description="Tendencias de exposición, morbilidad, accidentes, enfermedades profesionales y ausentismo."
        />
    );
}
