import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred, router } from '@inertiajs/react';
import {
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    FileText,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import TableSkeleton from '@/components/table-skeleton';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { document } from '@/routes';
import sisat from '@/routes/sisat';
import type { Company, SisatActivity, SisatModule } from '@/types';
import { monthName, participation } from './format';
import ProgramExecutionDialog from './program-execution-dialog';
import ProgramStoreDialog from './program-store-dialog';
import type {
    Program,
    ProgramBoardConfig,
    ProgramItem,
    ProgramItemState,
} from './types';

/** Props the server sends to every "program" board page (ProgramBoardData). */
export type ProgramBoardPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    board: ProgramBoardConfig;
    year: number;
    progress?: number;
    program?: Program;
};

type ProgramBoardProps = ProgramBoardPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
};

const states: Record<ProgramItemState, { label: string; className: string }> = {
    done: {
        label: 'Ejecutada',
        className: 'border-success/40 bg-success/10 text-success',
    },
    late: {
        label: 'Atrasada',
        className: 'border-destructive/40 bg-destructive/10 text-destructive',
    },
    planned: { label: 'Programada', className: '' },
};

/**
 * Whole page of a "program" activity: the yearly program of trainings,
 * campaigns, drills... Each activity is programmed in a month and its
 * execution is registered once, with the participants and the evidence.
 * The progress is executed ÷ programmed until the current month.
 */
export default function ProgramBoard({
    currentCompany: company,
    module,
    activity,
    board,
    year,
    progress,
    program,
    description,
}: ProgramBoardProps) {
    const canRecord = useCanRecordActivity();
    const [isStoreOpen, setIsStoreOpen] = useState(false);
    const [executingItem, setExecutingItem] = useState<ProgramItem | null>(
        null,
    );
    const [deletingItem, setDeletingItem] = useState<ProgramItem | null>(null);
    const [isChangingYear, setIsChangingYear] = useState(false);

    const changeYear = (nextYear: number) => {
        router.reload({
            only: ['year', 'program'],
            data: { year: nextYear },
            onStart: () => setIsChangingYear(true),
            onFinish: () => setIsChangingYear(false),
        });
    };

    const totals = program?.totals;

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
                            Programar actividad
                        </Button>
                    )
                }
            />

            <ActivityProgress progress={progress} />

            <Card
                className={cn(
                    'gap-0 py-0 transition-opacity',
                    isChangingYear && 'opacity-50',
                )}
                aria-busy={isChangingYear}
            >
                <CardHeader className="flex flex-col gap-4 border-b px-5 py-4 md:flex-row md:items-center md:justify-between">
                    <div className="flex items-center gap-1">
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() => changeYear(year - 1)}
                            disabled={isChangingYear}
                            aria-label="Año anterior"
                        >
                            <ChevronLeft />
                        </Button>
                        <CardTitle className="tabular-nums">
                            Programa {year}
                        </CardTitle>
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() => changeYear(year + 1)}
                            disabled={isChangingYear}
                            aria-label="Año siguiente"
                        >
                            <ChevronRight />
                        </Button>
                    </div>

                    {totals && (
                        <div className="flex flex-wrap gap-6 text-sm">
                            <div title="Ejecutadas ÷ programadas hasta el mes en curso">
                                <span className="text-muted-foreground">
                                    Ejecutadas{' '}
                                </span>
                                <span className="font-semibold tabular-nums">
                                    {totals.executed} de {totals.due}
                                </span>
                                {totals.due > 0 && (
                                    <span className="text-xs text-muted-foreground tabular-nums">
                                        {' '}
                                        (
                                        {Math.round(
                                            (totals.executed / totals.due) *
                                                100,
                                        )}{' '}
                                        %)
                                    </span>
                                )}
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    {board.participation}{' '}
                                </span>
                                <span className="font-semibold tabular-nums">
                                    {participation(
                                        totals.participants,
                                        totals.invited,
                                    )}
                                </span>
                            </div>
                        </div>
                    )}
                </CardHeader>

                <CardContent className="px-0">
                    <Deferred
                        data="program"
                        fallback={<TableSkeleton rows={5} />}
                    >
                        {program && program.items.length === 0 ? (
                            <Empty>
                                <EmptyHeader>
                                    <EmptyMedia variant="icon">
                                        <CalendarDays />
                                    </EmptyMedia>
                                    <EmptyTitle>
                                        No hay actividades programadas en {year}
                                    </EmptyTitle>
                                    {canRecord && (
                                        <EmptyDescription>
                                            Usa «Programar actividad» para
                                            planificar la primera.
                                        </EmptyDescription>
                                    )}
                                </EmptyHeader>
                            </Empty>
                        ) : (
                            program && (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="px-5">
                                                Actividad
                                            </TableHead>
                                            <TableHead>Mes</TableHead>
                                            <TableHead>Estado</TableHead>
                                            <TableHead>
                                                {board.participation}
                                            </TableHead>
                                            <TableHead className="px-5">
                                                <span className="sr-only">
                                                    Acciones
                                                </span>
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {program.items.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="px-5 font-medium">
                                                    {item.name}
                                                </TableCell>
                                                <TableCell>
                                                    {monthName(item.month)}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant="outline"
                                                        className={
                                                            states[item.state]
                                                                .className
                                                        }
                                                    >
                                                        {
                                                            states[item.state]
                                                                .label
                                                        }
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="tabular-nums">
                                                    {item.execution ? (
                                                        participation(
                                                            item.execution
                                                                .participants,
                                                            item.execution
                                                                .invited,
                                                        )
                                                    ) : (
                                                        <span className="text-muted-foreground">
                                                            — / {item.invited}
                                                        </span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="px-5">
                                                    <div className="flex items-center justify-end gap-1">
                                                        {item.execution
                                                            ?.document && (
                                                            <Button
                                                                asChild
                                                                variant="ghost"
                                                                size="sm"
                                                                title={`Evidencia: ${item.execution.document.filename}`}
                                                            >
                                                                <a
                                                                    href={
                                                                        document(
                                                                            item
                                                                                .execution
                                                                                .document,
                                                                        ).url
                                                                    }
                                                                >
                                                                    <FileText />
                                                                    <span className="sr-only">
                                                                        Descargar
                                                                        evidencia
                                                                    </span>
                                                                </a>
                                                            </Button>
                                                        )}
                                                        {canRecord &&
                                                            !item.execution && (
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        setExecutingItem(
                                                                            item,
                                                                        )
                                                                    }
                                                                >
                                                                    Registrar
                                                                    ejecución
                                                                </Button>
                                                            )}
                                                        {canRecord && (
                                                            <Button
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() =>
                                                                    setDeletingItem(
                                                                        item,
                                                                    )
                                                                }
                                                                aria-label={`Eliminar ${item.name}`}
                                                            >
                                                                <Trash2 />
                                                            </Button>
                                                        )}
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            )
                        )}
                    </Deferred>
                </CardContent>
            </Card>

            <ProgramStoreDialog
                module={module}
                activity={activity}
                year={year}
                suggestions={board.suggestions}
                open={isStoreOpen}
                onOpenChange={setIsStoreOpen}
            />

            <ProgramExecutionDialog
                module={module}
                activity={activity}
                item={executingItem}
                onClose={() => setExecutingItem(null)}
            />

            <ConfirmDeleteDialog
                form={sisat.result.form({ module, activity })}
                open={deletingItem !== null}
                onOpenChange={(open) => !open && setDeletingItem(null)}
                title="Eliminar actividad"
                description={`¿Eliminar «${deletingItem?.name ?? ''}» del programa? Se pierde también su ejecución.`}
            >
                <input type="hidden" name="step" value="delete" />
                <input
                    type="hidden"
                    name="result[id]"
                    value={deletingItem?.id ?? ''}
                />
            </ConfirmDeleteDialog>
        </div>
    );
}
