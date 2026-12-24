import { useCan } from '@/hooks/use-can';
import { Deferred, router } from '@inertiajs/react';
import {
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    FileText,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import TrainingController from '@/actions/App/Http/Controllers/TrainingController';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import { participation } from '@/components/sisat/program-board/format';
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
import type { Company, SisatActivity, SisatModule } from '@/types';
import TrainingExecutionDialog from './training-execution-dialog';
import TrainingFormDialog from './training-form-dialog';
import type {
    Training,
    TrainingOption,
    TrainingProgram,
    TrainingState,
} from './types';

/** Props the server sends to the training page (HealthSafetyTraining). */
export type TrainingBoardPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    year: number;
    suggestions: string[];
    months: TrainingOption[];
    modes: TrainingOption[];
    progress?: number;
    program?: TrainingProgram;
};

type TrainingBoardProps = TrainingBoardPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
};

const states: Record<TrainingState, { label: string; className: string }> = {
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
 * Yearly training program of the company (SISAT 3.b): each training is
 * programmed in a month and its execution registered with participants,
 * evaluation and evidence. Every part can be edited or removed. The
 * progress is executed ÷ programmed until the current month.
 */
export default function TrainingBoard({
    currentCompany: company,
    module,
    activity,
    year,
    suggestions,
    months,
    modes,
    progress,
    program,
    description,
}: TrainingBoardProps) {
    const can = useCan();
    // Their routes accept any of the two permissions.
    const canRecord =
        can('update.sisat-security') || can('update.sisat-medical');
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editing, setEditing] = useState<Training | null>(null);
    const [executing, setExecuting] = useState<Training | null>(null);
    const [deleting, setDeleting] = useState<Training | null>(null);
    const [isChangingYear, setIsChangingYear] = useState(false);

    const changeYear = (nextYear: number) => {
        router.reload({
            only: ['year', 'program'],
            data: { year: nextYear },
            onStart: () => setIsChangingYear(true),
            onFinish: () => setIsChangingYear(false),
        });
    };

    const openForm = (training: Training | null) => {
        setEditing(training);
        setIsFormOpen(true);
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
                        <Button onClick={() => openForm(null)}>
                            <Plus />
                            Programar capacitación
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
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    Capacitados / convocados{' '}
                                </span>
                                <span className="font-semibold tabular-nums">
                                    {participation(
                                        totals.participants,
                                        totals.called,
                                    )}
                                </span>
                            </div>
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
                                        No hay capacitaciones programadas en{' '}
                                        {year}
                                    </EmptyTitle>
                                    {canRecord && (
                                        <EmptyDescription>
                                            Usa «Programar capacitación» para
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
                                                Capacitación
                                            </TableHead>
                                            <TableHead>Mes</TableHead>
                                            <TableHead>Estado</TableHead>
                                            <TableHead>
                                                Capacitados / convocados
                                            </TableHead>
                                            <TableHead>
                                                Aprobados / evaluados
                                            </TableHead>
                                            <TableHead>Modalidad</TableHead>
                                            <TableHead className="px-5">
                                                <span className="sr-only">
                                                    Acciones
                                                </span>
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {program.items.map((training) => (
                                            <TrainingRow
                                                key={training.id}
                                                training={training}
                                                canRecord={canRecord}
                                                onEdit={openForm}
                                                onExecute={setExecuting}
                                                onDelete={setDeleting}
                                            />
                                        ))}
                                    </TableBody>
                                </Table>
                            )
                        )}
                    </Deferred>
                </CardContent>
            </Card>

            <TrainingFormDialog
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                training={editing}
                year={year}
                months={months}
                suggestions={suggestions}
            />

            <TrainingExecutionDialog
                training={executing}
                modes={modes}
                onClose={() => setExecuting(null)}
            />

            <ConfirmDeleteDialog
                form={TrainingController.destroy.form(deleting?.id ?? 0)}
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title="Eliminar capacitación"
                description={`¿Eliminar «${deleting?.activity ?? ''}» del programa? Se pierde también su ejecución; los archivos de evidencia se conservan.`}
            />
        </div>
    );
}

function TrainingRow({
    training,
    canRecord,
    onEdit,
    onExecute,
    onDelete,
}: {
    training: Training;
    canRecord: boolean;
    onEdit: (training: Training) => void;
    onExecute: (training: Training) => void;
    onDelete: (training: Training) => void;
}) {
    const isExecuted = training.executed_at !== null;
    const evidence = training.documents[0];

    return (
        <TableRow>
            <TableCell className="px-5 font-medium">
                {training.activity}
            </TableCell>
            <TableCell>{training.month_label}</TableCell>
            <TableCell>
                <Badge
                    variant="outline"
                    className={states[training.state].className}
                >
                    {states[training.state].label}
                </Badge>
            </TableCell>
            <TableCell className="tabular-nums">
                {isExecuted ? (
                    participation(training.participants ?? 0, training.called)
                ) : (
                    <span className="text-muted-foreground">
                        — / {training.called}
                    </span>
                )}
            </TableCell>
            <TableCell className="tabular-nums">
                {training.evaluated !== null
                    ? participation(training.approved ?? 0, training.evaluated)
                    : '—'}
            </TableCell>
            <TableCell>{training.mode_label ?? '—'}</TableCell>
            <TableCell className="px-5">
                <div className="flex items-center justify-end gap-1">
                    {evidence && (
                        <Button
                            asChild
                            variant="ghost"
                            size="sm"
                            title={`Evidencia: ${evidence.filename}${training.documents.length > 1 ? ` (y ${training.documents.length - 1} más)` : ''}`}
                        >
                            <a href={document(evidence).url}>
                                <FileText />
                                <span className="sr-only">
                                    Descargar evidencia
                                </span>
                            </a>
                        </Button>
                    )}
                    {canRecord && (
                        <>
                            <Button
                                variant={isExecuted ? 'ghost' : 'outline'}
                                size="sm"
                                onClick={() => onExecute(training)}
                                title={
                                    isExecuted
                                        ? 'Corregir ejecución'
                                        : undefined
                                }
                            >
                                <ClipboardCheck />
                                {isExecuted ? (
                                    <span className="sr-only">
                                        Corregir ejecución
                                    </span>
                                ) : (
                                    'Registrar ejecución'
                                )}
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => onEdit(training)}
                                title="Editar"
                                aria-label={`Editar ${training.activity}`}
                            >
                                <Pencil />
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                onClick={() => onDelete(training)}
                                title="Eliminar"
                                aria-label={`Eliminar ${training.activity}`}
                            >
                                <Trash2 />
                            </Button>
                        </>
                    )}
                </div>
            </TableCell>
        </TableRow>
    );
}
