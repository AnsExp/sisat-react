import { FolderCheck, FolderOpen, Paperclip } from 'lucide-react';
import { useState } from 'react';
import {
    CaseCloseDialog,
    CaseReopenDialog,
} from '@/components/sisat/accidents/case-closure-dialogs';
import type {
    AccidentCase,
    ClosureReason,
} from '@/components/sisat/accidents/types';
import { formatCaseDate } from '@/components/sisat/case-board/format';
import IncidentBoard from '@/components/sisat/incident-board/incident-board';
import type { IncidentBoardPageProps } from '@/components/sisat/incident-board/incident-board';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import { document } from '@/routes';

type Notices = {
    on_time: number;
    /** Accidents notified, or with the legal term expired. */
    due: number;
    /** Accidents not notified, with the legal term expired. */
    overdue: number;
};

type AccidentInvestigationProcedureProps =
    IncidentBoardPageProps<AccidentCase> & {
        notices?: Notices;
        closure_reasons: ClosureReason[];
    };

/**
 * Page of the "accident investigation procedure" activity of the "workplace
 * accidents" SISAT module (literal 5.a): registered → notified to the social
 * security → investigated → corrective actions closed. A case can also be
 * closed early with a reason, and reopened.
 */
export default function AccidentInvestigationProcedure(
    props: AccidentInvestigationProcedureProps,
) {
    const [caseToClose, setCaseToClose] = useState<AccidentCase | null>(null);
    const [caseToReopen, setCaseToReopen] = useState<AccidentCase | null>(null);

    return (
        <>
            <IncidentBoard
                page={props}
                description="Investigación, reporte y datos de los accidentes e incidentes de trabajo."
                storeTitle="Nuevo evento"
                storeDescription="Registra el accidente o el incidente de un trabajador."
                indicators={<NoticesCard notices={props.notices} />}
                canAdvance={(accident) => !accident.is_closed}
                renderActions={(accident) =>
                    accident.closure ? (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setCaseToReopen(accident)}
                        >
                            <FolderOpen />
                            Reabrir
                        </Button>
                    ) : (
                        !accident.is_closed && (
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-muted-foreground"
                                onClick={() => setCaseToClose(accident)}
                            >
                                <FolderCheck />
                                Cerrar
                            </Button>
                        )
                    )
                }
                renderExtra={(accident) => (
                    <>
                        <ClosureNote accident={accident} />
                        <NoticeDue notice={accident.pending_notice} />
                    </>
                )}
            />
            <CaseCloseDialog
                module={props.module}
                activity={props.activity}
                accident={caseToClose}
                reasons={props.closure_reasons}
                onClose={() => setCaseToClose(null)}
            />
            <CaseReopenDialog
                module={props.module}
                activity={props.activity}
                accident={caseToReopen}
                onClose={() => setCaseToReopen(null)}
            />
        </>
    );
}

/** Reason, date and details of a case closed early. */
function ClosureNote({ accident }: { accident: AccidentCase }) {
    const { closure } = accident;

    if (!closure) {
        return accident.reopenings > 0 ? (
            <p className="mt-1 text-xs text-muted-foreground">
                Reabierto{' '}
                {accident.reopenings === 1
                    ? 'una vez'
                    : `${accident.reopenings} veces`}
            </p>
        ) : null;
    }

    return (
        <div className="mt-2 grid gap-1 rounded-md border border-dashed p-2 text-xs">
            <div className="flex items-center gap-2">
                <Badge variant="secondary">Cerrado</Badge>
                <span className="font-medium">{closure.reason_label}</span>
                <span className="text-muted-foreground">
                    · {formatCaseDate(closure.date)}
                </span>
                {closure.document && (
                    <a
                        href={document(closure.document).url}
                        className="ms-auto text-muted-foreground hover:text-foreground"
                        title={`Evidencia: ${closure.document.filename}`}
                    >
                        <Paperclip className="size-3" />
                        <span className="sr-only">
                            Descargar evidencia del cierre
                        </span>
                    </a>
                )}
            </div>
            {closure.details && (
                <p className="line-clamp-3 text-muted-foreground">
                    {closure.details}
                </p>
            )}
        </div>
    );
}

/** Deadline of the notice to the social security while it is pending. */
function NoticeDue({ notice }: { notice: AccidentCase['pending_notice'] }) {
    return (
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
                    Plazo: 10 días hábiles desde el accidente, sin fines de
                    semana ni días festivos
                </span>
            </CardContent>
        </Card>
    );
}
