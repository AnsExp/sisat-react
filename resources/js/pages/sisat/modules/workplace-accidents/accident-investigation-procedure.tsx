import { formatCaseDate } from '@/components/sisat/case-board/format';
import IncidentBoard from '@/components/sisat/incident-board/incident-board';
import type { IncidentBoardPageProps } from '@/components/sisat/incident-board/incident-board';
import type { WorkIncident } from '@/components/sisat/incident-board/types';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

type AccidentCase = WorkIncident & {
    /** Null for the incidents and once the notice was presented. */
    pending_notice: { due: string; is_overdue: boolean } | null;
};

type Notices = {
    on_time: number;
    /** Accidents notified, or with the legal term expired. */
    due: number;
    /** Accidents not notified, with the legal term expired. */
    overdue: number;
};

type AccidentInvestigationProcedureProps =
    IncidentBoardPageProps<AccidentCase> & { notices?: Notices };

/**
 * Page of the "accident investigation procedure" activity of the "workplace
 * accidents" SISAT module (literal 5.a): registered → notified to the social
 * security → investigated → corrective actions closed.
 */
export default function AccidentInvestigationProcedure(
    props: AccidentInvestigationProcedureProps,
) {
    return (
        <IncidentBoard
            page={props}
            description="Investigación, reporte y datos de los accidentes e incidentes de trabajo."
            storeTitle="Nuevo evento"
            storeDescription="Registra el accidente o el incidente de un trabajador."
            indicators={<NoticesCard notices={props.notices} />}
            renderExtra={({ pending_notice: notice }) =>
                notice && (
                    <p
                        className={cn(
                            'mt-1 text-xs',
                            notice.is_overdue
                                ? 'font-medium text-red-700 dark:text-red-400'
                                : 'text-muted-foreground',
                        )}
                    >
                        {notice.is_overdue
                            ? 'Aviso vencido el '
                            : 'Presentar aviso hasta el '}
                        {formatCaseDate(notice.due)}
                    </p>
                )
            }
        />
    );
}

/** Accidents notified to the social security within the legal term. */
function NoticesCard({ notices }: { notices?: Notices }) {
    return (
        <Card className="py-3">
            <CardContent className="flex flex-wrap items-baseline gap-x-2 gap-y-1 px-4 text-sm">
                <span className="text-muted-foreground">
                    Avisos presentados en plazo
                </span>
                {notices === undefined ? (
                    <Skeleton className="h-5 w-24" />
                ) : (
                    <>
                        <span className="font-semibold tabular-nums">
                            {notices.on_time} de {notices.due}
                            {notices.due > 0 &&
                                ` (${Math.round((notices.on_time / notices.due) * 100)} %)`}
                        </span>
                        {notices.overdue > 0 && (
                            <span className="font-medium text-red-700 dark:text-red-400">
                                · {notices.overdue} sin presentar y fuera de
                                plazo
                            </span>
                        )}
                    </>
                )}
                <span className="text-xs text-muted-foreground sm:ms-auto">
                    Plazo: 10 días laborables desde el accidente, sin contar
                    feriados
                </span>
            </CardContent>
        </Card>
    );
}
