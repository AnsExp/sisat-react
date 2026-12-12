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
        className:
            'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    },
    late: {
        label: 'Atrasada',
        className:
            'border-red-500/40 bg-red-500/10 text-red-700 dark:text-red-400',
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
                    <Button onClick={() => setIsStoreOpen(true)}>
                        <Plus />
                        Programar actividad
                    </Button>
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
                            {board.training && (
                                <div title="Eficacia: trabajadores que aprueban ÷ trabajadores evaluados">
                                    <span className="text-muted-foreground">
                                        Aprobados / evaluados{' '}
                                    </span>
                                    <span className="font-semibold tabular-nums">
                                        {participation(
                                            totals.approved,
                                            totals.evaluated,
                                        )}
                                    </span>
                                </div>
                            )}
                        </div>
                    )}
                </CardHeader>

                <CardContent className="px-0">
                    <Deferred
                        data="program"
                        fallback={<TableSkeleton rows={5} />}
                    >
                        {program && program.items.length === 0 ? (
                            <div className="flex flex-col items-center gap-2 px-6 py-12 text-center">
                                <div className="rounded-lg bg-muted p-3 text-muted-foreground">
                                    <CalendarDays className="size-5" />
                                </div>
                                <p className="font-medium">
                                    No hay actividades programadas en {year}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Usa «Programar actividad» para planificar la
                                    primera.
                                </p>
                            </div>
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
                                            {board.training && (
                                                <>
                                                    <TableHead>
                                                        Aprobados / evaluados
                                                    </TableHead>
                                                    <TableHead>
                                                        Modalidad
                                                    </TableHead>
                                                </>
                                            )}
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
                                                {board.training && (
                                                    <>
                                                        <TableCell className="tabular-nums">
                                                            {item.execution
                                                                ?.evaluated !=
                                                            null
                                                                ? participation(
                                                                      item
                                                                          .execution
                                                                          .approved ??
                                                                          0,
                                                                      item
                                                                          .execution
                                                                          .evaluated,
                                                                  )
                                                                : '—'}
                                                        </TableCell>
                                                        <TableCell>
                                                            {item.execution
                                                                ?.modality_label ??
                                                                '—'}
                                                        </TableCell>
                                                    </>
                                                )}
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
                                                        {!item.execution && (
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
                training={board.training}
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
