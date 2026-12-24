import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred, router } from '@inertiajs/react';
import { FileText, Lock, Plus, Users } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import DataPagination from '@/components/data-pagination';
import SearchInput from '@/components/search-input';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import { formatCaseDate } from '@/components/sisat/case-board/format';
import TableSkeleton from '@/components/table-skeleton';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { cn } from '@/lib/utils';
import { document } from '@/routes';
import type { Company, Paginated, SisatActivity, SisatModule } from '@/types';
import type {
    WorkerOption,
    WorkerRow,
    WorkersBoardConfig,
    WorkersFilters,
    WorkerStateTone,
} from './types';
import WorkerRecordDialog from './worker-record-dialog';

/** Props the server sends to every "workers" board page (WorkersBoardData). */
export type WorkersBoardPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    board: WorkersBoardConfig;
    filters: WorkersFilters;
    progress?: number;
    counts?: Record<string, number>;
    workers?: Paginated<WorkerRow>;
    employees?: WorkerOption[];
};

type WorkersBoardProps = WorkersBoardPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
    /** Note shown above the board, e.g. a change that is pending. */
    notice?: string;
};

const SEARCH_DELAY_MS = 300;

const toneClasses: Record<WorkerStateTone, string> = {
    ok: 'border-success/40 bg-success/10 text-success',
    warn: 'border-warning/40 bg-warning/10 text-warning',
    bad: 'border-destructive/40 bg-destructive/10 text-destructive',
};

/**
 * Whole page of a "workers" activity: one row per employee with its state,
 * its fields and its evidence, filtered by state and searched by name, id
 * card or position. Each employee has a single record; registering it
 * again keeps the previous one in its history.
 */
export default function WorkersBoard({
    currentCompany: company,
    module,
    activity,
    board,
    filters,
    progress,
    counts,
    workers,
    employees,
    description,
    notice,
}: WorkersBoardProps) {
    const canRecord = useCanRecordActivity();
    const [search, setSearch] = useState(filters.search);
    const [isFiltering, setIsFiltering] = useState(false);
    const [dialogRow, setDialogRow] = useState<WorkerRow | null>(null);
    const [isDialogOpen, setIsDialogOpen] = useState(false);
    const isFirstRender = useRef(true);
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        'workers',
        'page',
    );

    const applyFilters = (nextFilters: WorkersFilters) => {
        router.reload({
            only: ['workers', 'filters'],
            data: { ...nextFilters, page: 1 },
            onStart: () => setIsFiltering(true),
            onFinish: () => setIsFiltering(false),
        });
    };

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;

            return;
        }

        const timeout = setTimeout(
            () => applyFilters({ ...filters, search }),
            SEARCH_DELAY_MS,
        );

        return () => clearTimeout(timeout);
        // Only the typed search triggers the reload.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const openDialog = (row: WorkerRow | null) => {
        setDialogRow(row);
        setIsDialogOpen(true);
    };

    const filterOptions = [
        { key: 'all', label: 'Todos' },
        ...board.states.map(({ key, label }) => ({ key, label })),
        ...(board.population ? [] : [{ key: 'none', label: 'Sin registro' }]),
    ];
    const isBusy = isLoading || isFiltering;

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description={description}
                actions={
                    canRecord && (
                        <Button onClick={() => openDialog(null)}>
                            <Plus />
                            {board.action}
                        </Button>
                    )
                }
            />

            {notice && (
                <Alert>
                    <AlertDescription>{notice}</AlertDescription>
                </Alert>
            )}

            {board.confidential && (
                <Alert>
                    <Lock />
                    <AlertDescription>
                        Información confidencial: solo deben consultarla y
                        registrarla los profesionales de la salud del SISAT
                        (Arts. 44 y 45).
                    </AlertDescription>
                </Alert>
            )}

            <ActivityProgress progress={progress} />

            <Card
                className={cn(
                    'gap-0 py-0 transition-opacity',
                    isBusy && 'opacity-50',
                )}
                aria-busy={isBusy}
            >
                <CardHeader className="flex flex-col gap-4 border-b px-5 py-4 md:flex-row md:items-center md:justify-between">
                    <div className="flex flex-col gap-1">
                        <CardTitle>
                            {board.population ?? 'Trabajadores'}
                        </CardTitle>
                        <CardDescription>
                            {workers
                                ? `${workers.meta.total} ${workers.meta.total === 1 ? 'trabajador' : 'trabajadores'}`
                                : 'Cargando...'}
                        </CardDescription>
                    </div>
                    <SearchInput
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Buscar trabajador, cédula o puesto"
                        className="md:w-72"
                        aria-label="Buscar trabajador"
                    />
                </CardHeader>

                <div className="flex flex-wrap gap-2 border-b px-5 py-3">
                    {filterOptions.map((option) => (
                        <Button
                            key={option.key}
                            size="sm"
                            variant={
                                filters.filter === option.key
                                    ? 'default'
                                    : 'outline'
                            }
                            onClick={() =>
                                applyFilters({ search, filter: option.key })
                            }
                        >
                            {option.label}
                            <span className="tabular-nums opacity-70">
                                {counts?.[option.key] ?? 0}
                            </span>
                        </Button>
                    ))}
                </div>

                <CardContent className="px-0">
                    <Deferred data="workers" fallback={<TableSkeleton />}>
                        {workers && workers.data.length === 0 ? (
                            <Empty>
                                <EmptyHeader>
                                    <EmptyMedia variant="icon">
                                        <Users />
                                    </EmptyMedia>
                                    <EmptyTitle>
                                        {filters.search ||
                                        filters.filter !== 'all'
                                            ? 'Sin resultados'
                                            : board.population
                                              ? 'Aún no hay registros'
                                              : 'Aún no hay trabajadores'}
                                    </EmptyTitle>
                                    <EmptyDescription>
                                        {filters.search ||
                                        filters.filter !== 'all'
                                            ? 'Prueba con otra búsqueda o filtro.'
                                            : board.population
                                              ? `Usa «${board.action}» para registrar el primero.`
                                              : 'Registra trabajadores en la empresa.'}
                                    </EmptyDescription>
                                </EmptyHeader>
                            </Empty>
                        ) : (
                            workers && (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="px-5">
                                                Trabajador
                                            </TableHead>
                                            <TableHead>Puesto / área</TableHead>
                                            {board.fields.map((field) => (
                                                <TableHead key={field.key}>
                                                    {field.label}
                                                </TableHead>
                                            ))}
                                            <TableHead>Estado</TableHead>
                                            <TableHead className="px-5">
                                                <span className="sr-only">
                                                    Acciones
                                                </span>
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {workers.data.map((row) => {
                                            const state = board.states.find(
                                                ({ key }) =>
                                                    key === row.record?.state,
                                            );

                                            return (
                                                <TableRow key={row.employee.id}>
                                                    <TableCell className="px-5">
                                                        <div className="font-medium">
                                                            {
                                                                row.employee
                                                                    .full_name
                                                            }
                                                        </div>
                                                        <div className="text-xs text-muted-foreground tabular-nums">
                                                            CI{' '}
                                                            {
                                                                row.employee
                                                                    .id_card
                                                            }
                                                        </div>
                                                    </TableCell>
                                                    <TableCell>
                                                        <div>
                                                            {row.employee
                                                                .position ??
                                                                '—'}
                                                        </div>
                                                        <div className="text-xs text-muted-foreground">
                                                            {
                                                                row.employee
                                                                    .workspace
                                                            }
                                                        </div>
                                                    </TableCell>
                                                    {board.fields.map(
                                                        (field) => {
                                                            const value =
                                                                row.record
                                                                    ?.fields[
                                                                    field.key
                                                                ];

                                                            return (
                                                                <TableCell
                                                                    key={
                                                                        field.key
                                                                    }
                                                                >
                                                                    {value
                                                                        ? field.type ===
                                                                          'date'
                                                                            ? formatCaseDate(
                                                                                  value,
                                                                              )
                                                                            : value
                                                                        : '—'}
                                                                </TableCell>
                                                            );
                                                        },
                                                    )}
                                                    <TableCell>
                                                        {state ? (
                                                            <Badge
                                                                variant="outline"
                                                                className={
                                                                    toneClasses[
                                                                        state
                                                                            .tone
                                                                    ]
                                                                }
                                                            >
                                                                {state.label}
                                                            </Badge>
                                                        ) : (
                                                            <Badge variant="secondary">
                                                                Sin registro
                                                            </Badge>
                                                        )}
                                                    </TableCell>
                                                    <TableCell className="px-5">
                                                        <div className="flex items-center justify-end gap-1">
                                                            {row.record
                                                                ?.document && (
                                                                <Button
                                                                    asChild
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    title={`Evidencia: ${row.record.document.filename}`}
                                                                >
                                                                    <a
                                                                        href={
                                                                            document(
                                                                                row
                                                                                    .record
                                                                                    .document,
                                                                            )
                                                                                .url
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
                                                            {canRecord && (
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        openDialog(
                                                                            row,
                                                                        )
                                                                    }
                                                                >
                                                                    {row.record
                                                                        ? 'Actualizar'
                                                                        : 'Registrar'}
                                                                </Button>
                                                            )}
                                                        </div>
                                                    </TableCell>
                                                </TableRow>
                                            );
                                        })}
                                    </TableBody>
                                </Table>
                            )
                        )}
                    </Deferred>
                </CardContent>

                {workers && workers.meta.last_page > 1 && (
                    <div className="border-t px-5 py-3">
                        <DataPagination
                            meta={workers.meta}
                            pageUrl={pageUrl}
                            onPageChange={goToPage}
                            disabled={isBusy}
                        />
                    </div>
                )}
            </Card>

            <WorkerRecordDialog
                module={module}
                activity={activity}
                config={board}
                open={isDialogOpen}
                row={dialogRow}
                employees={employees}
                onClose={() => setIsDialogOpen(false)}
            />
        </div>
    );
}
