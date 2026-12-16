import { Deferred, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { LayoutDashboard, Plus, Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import AbsenceFormDialog from '@/components/absences/absence-form-dialog';
import AbsencesTable from '@/components/absences/absences-table';
import Heading from '@/components/heading';
import TableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    dashboard as absencesDashboard,
    index as absencesIndex,
} from '@/routes/absences';
import type {
    Absence,
    AbsenceCause,
    AbsenceCauseOption,
    AbsenceFilters,
    Paginated,
} from '@/types';

type IndexProps = {
    filters: AbsenceFilters;
    causes: AbsenceCauseOption[];
    data?: Paginated<Absence>;
};

/** Value of the "all" option: Radix Select items can not use ''. */
const allOption = 'all';

const typingDelay = 400;

const emptyFilters: AbsenceFilters = {
    search: null,
    cause: null,
    from: null,
    to: null,
};

/** Query string of the filters, without the empty ones. */
function filtersQuery(filters: AbsenceFilters): Record<string, string> {
    return Object.fromEntries(
        Object.entries(filters).filter(
            (entry): entry is [string, string] =>
                entry[1] !== null && entry[1] !== '',
        ),
    );
}

function hasActiveFilters(filters: AbsenceFilters): boolean {
    return Object.values(filters).some((value) => value !== null);
}

/**
 * Absences of the employees of the company, the latest first, and the form
 * to register a new one.
 */
export default function Index({
    filters: appliedFilters,
    causes,
    data,
}: IndexProps) {
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);
    const [filters, setFilters] = useState<AbsenceFilters>(appliedFilters);
    const [search, setSearch] = useState(appliedFilters.search ?? '');
    const [isRefreshing, setIsRefreshing] = useState(false);

    setLayoutProps({
        breadcrumbs: [{ title: 'Ausentismo', href: absencesIndex() }],
    });

    const applyFilters = (nextFilters: AbsenceFilters) => {
        setFilters(nextFilters);

        // The page is not sent, so every filter change starts on page 1.
        router.get(absencesIndex().url, filtersQuery(nextFilters), {
            only: ['data', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsRefreshing(true),
            onFinish: () => setIsRefreshing(false),
        });
    };

    useEffect(() => {
        const typedSearch = search.trim() || null;

        if (typedSearch === filters.search) {
            return;
        }

        const timeout = setTimeout(
            () => applyFilters({ ...filters, search: typedSearch }),
            typingDelay,
        );

        return () => clearTimeout(timeout);
    }, [search]);

    return (
        <>
            <Head title="Ausentismo" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Ausentismo"
                        description="Ausencias de los empleados de la empresa."
                    />
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={absencesDashboard()}>
                                <LayoutDashboard />
                                Dashboard
                            </Link>
                        </Button>
                        <AbsenceFormDialog
                            causes={causes}
                            open={isCreateDialogOpen}
                            onOpenChange={setIsCreateDialogOpen}
                            trigger={
                                <Button>
                                    <Plus />
                                    Registrar ausencia
                                </Button>
                            }
                        />
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Empleado o cédula"
                            aria-label="Buscar por empleado o cédula"
                            className="pl-8"
                        />
                    </div>
                    <Select
                        value={filters.cause ?? allOption}
                        onValueChange={(value) =>
                            applyFilters({
                                ...filters,
                                cause:
                                    value === allOption
                                        ? null
                                        : (value as AbsenceCause),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-52"
                            aria-label="Filtrar por causa"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={allOption}>
                                Todas las causas
                            </SelectItem>
                            {causes.map((cause) => (
                                <SelectItem
                                    key={cause.value}
                                    value={cause.value}
                                >
                                    {cause.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Input
                        type="date"
                        className="w-40"
                        aria-label="Ausencias desde"
                        value={filters.from ?? ''}
                        max={filters.to ?? undefined}
                        onChange={(event) =>
                            applyFilters({
                                ...filters,
                                from: event.target.value || null,
                            })
                        }
                    />
                    <span className="text-sm text-muted-foreground" aria-hidden>
                        a
                    </span>
                    <Input
                        type="date"
                        className="w-40"
                        aria-label="Ausencias hasta"
                        value={filters.to ?? ''}
                        min={filters.from ?? undefined}
                        onChange={(event) =>
                            applyFilters({
                                ...filters,
                                to: event.target.value || null,
                            })
                        }
                    />
                    {hasActiveFilters(filters) && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                setSearch('');
                                applyFilters(emptyFilters);
                            }}
                        >
                            <X />
                            Limpiar
                        </Button>
                    )}
                </div>

                <Deferred data="data" fallback={<TableSkeleton />}>
                    {data && (
                        <div className="flex flex-col gap-2">
                            <p className="text-sm text-muted-foreground">
                                {data.meta.total === 1
                                    ? '1 ausencia'
                                    : `${data.meta.total} ausencias`}
                                {hasActiveFilters(filters) &&
                                    ' coinciden con los filtros'}
                            </p>
                            <AbsencesTable
                                absences={data}
                                causes={causes}
                                showEmployee
                                isRefreshing={isRefreshing}
                                emptyMessage={
                                    hasActiveFilters(filters)
                                        ? 'Ninguna ausencia coincide con los filtros.'
                                        : 'No hay ausencias registradas.'
                                }
                            />
                        </div>
                    )}
                </Deferred>
            </div>
        </>
    );
}
