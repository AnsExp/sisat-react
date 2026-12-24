import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred } from '@inertiajs/react';
import { CalendarDays, Plus } from 'lucide-react';
import { useState } from 'react';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import sisat from '@/routes/sisat';
import type { Company, SisatActivity, SisatModule } from '@/types';
import ReportDetail from './report-detail';
import ReportIssueDialog from './report-issue-dialog';
import ReportStoreDialog from './report-store-dialog';
import type { Report } from './types';

/** Props the server sends to every "report" board page (ReportBoardData). */
export type ReportBoardPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    suggestions: string[];
    progress?: number;
    /** The last added first. */
    reports?: Report[];
};

type ReportBoardProps = ReportBoardPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
};

/**
 * Whole page of a "report" activity: one report per period. Its sections are
 * marked one by one and, with all of them, the report is issued and no
 * longer changes. The progress is issued ÷ reports.
 */
export default function ReportBoard({
    currentCompany: company,
    module,
    activity,
    suggestions,
    progress,
    reports,
    description,
}: ReportBoardProps) {
    const canRecord = useCanRecordActivity();
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [isStoreOpen, setIsStoreOpen] = useState(false);
    const [isIssueOpen, setIsIssueOpen] = useState(false);
    const [isDeleteOpen, setIsDeleteOpen] = useState(false);

    // Without a valid selection (none yet, or it was removed), the last added.
    const selected =
        reports?.find(({ id }) => id === selectedId) ?? reports?.[0] ?? null;
    const issuedCount = reports?.filter(({ issued }) => issued).length ?? 0;

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description={description}
                actions={
                    canRecord && (
                        <Button onClick={() => setIsStoreOpen(true)}>
                            <Plus />
                            Agregar período
                        </Button>
                    )
                }
            />

            <ActivityProgress progress={progress} />

            <Deferred
                data="reports"
                fallback={<Skeleton className="h-72 rounded-xl" />}
            >
                {reports && selected ? (
                    <div className="grid items-start gap-4 md:grid-cols-[minmax(14rem,1fr)_2fr]">
                        <Card className="gap-0 py-0">
                            <CardHeader className="flex flex-row items-center justify-between gap-2 border-b px-4 py-3">
                                <CardTitle className="text-base">
                                    Períodos
                                </CardTitle>
                                <span className="text-xs text-muted-foreground tabular-nums">
                                    {issuedCount} de {reports.length} emitidos
                                </span>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-1 p-2">
                                {reports.map((report) => (
                                    <Button
                                        variant="ghost"
                                        key={report.id}
                                        type="button"
                                        onClick={() => setSelectedId(report.id)}
                                        aria-pressed={report.id === selected.id}
                                        className={cn(
                                            'h-auto w-full justify-between px-3 text-left font-normal whitespace-normal',
                                            report.id === selected.id &&
                                                'bg-muted',
                                        )}
                                    >
                                        <span className="min-w-0 font-medium break-words">
                                            {report.period}
                                        </span>
                                        <ReportState report={report} />
                                    </Button>
                                ))}
                            </CardContent>
                        </Card>

                        <ReportDetail
                            key={selected.id}
                            module={module}
                            activity={activity}
                            report={selected}
                            onIssue={() => setIsIssueOpen(true)}
                            onDelete={() => setIsDeleteOpen(true)}
                        />
                    </div>
                ) : (
                    <Card>
                        <CardContent className="flex flex-col items-center gap-2 py-6 text-center">
                            <div className="rounded-lg bg-muted p-3 text-muted-foreground">
                                <CalendarDays className="size-5" />
                            </div>
                            <p className="font-medium">Aún no hay períodos</p>
                            {canRecord && (
                                <p className="text-sm text-muted-foreground">
                                    Usa «Agregar período» para empezar el primer
                                    informe.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                )}
            </Deferred>

            <ReportStoreDialog
                module={module}
                activity={activity}
                suggestions={suggestions}
                open={isStoreOpen}
                onOpenChange={setIsStoreOpen}
                onStored={() => setSelectedId(null)}
            />

            {selected && (
                <>
                    <ReportIssueDialog
                        module={module}
                        activity={activity}
                        report={selected}
                        open={isIssueOpen}
                        onOpenChange={setIsIssueOpen}
                    />

                    <ConfirmDeleteDialog
                        form={sisat.result.form({ module, activity })}
                        open={isDeleteOpen}
                        onOpenChange={setIsDeleteOpen}
                        title="Eliminar período"
                        description={`¿Eliminar «${selected.period}» y sus secciones marcadas?`}
                    >
                        <input type="hidden" name="step" value="delete" />
                        <input
                            type="hidden"
                            name="result[id]"
                            value={selected.id}
                        />
                    </ConfirmDeleteDialog>
                </>
            )}
        </div>
    );
}

function ReportState({ report }: { report: Report }) {
    return report.issued ? (
        <Badge
            variant="outline"
            className="border-success/40 bg-success/10 text-success"
        >
            Emitido
        </Badge>
    ) : (
        <Badge
            variant="outline"
            className="border-warning/40 bg-warning/10 text-warning"
        >
            En elaboración
        </Badge>
    );
}
