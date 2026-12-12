import ReportBoard from '@/components/sisat/report-board/report-board';
import type { ReportBoardPageProps } from '@/components/sisat/report-board/report-board';

/**
 * Page of the "health and work data analysis" activity of the "monitoring
 * and evaluation" SISAT module (literal 10.b): the integrated report of each
 * year.
 */
export default function HealthWorkDataAnalysis(props: ReportBoardPageProps) {
    return (
        <ReportBoard
            {...props}
            description="Informe integrado de las condiciones de trabajo y de salud de la empresa."
        />
    );
}
