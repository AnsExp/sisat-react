import { Deferred, Head, router } from '@inertiajs/react';
import { Building2, ClipboardList } from 'lucide-react';
import { useCallback, useState } from 'react';
import EmployeesFilters from '@/components/employees/employees-filters';
import EmployeesTable from '@/components/employees/employees-table';
import FemoFormDialog from '@/components/femo/femo-form-dialog';
import TableSkeleton from '@/components/table-skeleton';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as femoIndex } from '@/routes/femo';
import type {
    Company,
    Employee,
    EmployeeFilters,
    EmployeeSort,
    Paginated,
    Workspace,
} from '@/types';

type CompanyOption = Pick<Company, 'slug' | 'name'>;

type IndexProps = {
    companies: CompanyOption[];
    company: Company;
    filters: EmployeeFilters;
    workspaces: Workspace[];
    data?: Paginated<Employee>;
};

/**
 * Query string of the filters, without the empty ones nor the default sort,
 * so the URL stays short.
 */
function filtersQuery(
    filters: EmployeeFilters,
): Record<string, string | number> {
    const query: Record<string, string | number> = {};

    for (const [key, value] of Object.entries(filters)) {
        if (value !== null && value !== '') {
            query[key] = value;
        }
    }

    if (query.sort === 'name') {
        delete query.sort;
    }

    if (query.direction === 'asc') {
        delete query.direction;
    }

    return query;
}

function hasActiveFilters(filters: EmployeeFilters): boolean {
    return (
        !!filters.search ||
        filters.workspace_id !== null ||
        filters.position_id !== null ||
        filters.gender !== null ||
        filters.min_age !== null ||
        filters.max_age !== null
    );
}

export default function Index({
    companies,
    company,
    filters: appliedFilters,
    workspaces,
    data,
}: IndexProps) {
    const [filters, setFilters] = useState<EmployeeFilters>(appliedFilters);
    const [isRefreshing, setIsRefreshing] = useState(false);
    const [femoEmployee, setFemoEmployee] = useState<Employee | null>(null);
    const [isFemoDialogOpen, setIsFemoDialogOpen] = useState(false);

    const openFemoDialog = (employee: Employee) => {
        setFemoEmployee(employee);
        setIsFemoDialogOpen(true);
    };

    const applyFilters = useCallback(
        (nextFilters: EmployeeFilters) => {
            setFilters(nextFilters);

            // The page is not sent, so every filter change starts on page 1.
            router.get(
                femoIndex().url,
                { company: company.slug, ...filtersQuery(nextFilters) },
                {
                    only: ['data', 'filters'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    onStart: () => setIsRefreshing(true),
                    onFinish: () => setIsRefreshing(false),
                },
            );
        },
        [company.slug],
    );

    const handleSortChange = (sort: EmployeeSort) => {
        applyFilters({
            ...filters,
            sort,
            direction:
                filters.sort === sort && filters.direction === 'asc'
                    ? 'desc'
                    : 'asc',
        });
    };

    function changeCompany(slug: string) {
        router.get(
            femoIndex.url({ query: { company: slug } }),
            {},
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title={`FEMO · ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <header className="flex items-center gap-3">
                        <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <Building2 className="size-5" />
                        </div>
                        <div className="space-y-0.5">
                            <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                FEMO
                            </p>
                            <h2 className="text-xl font-semibold tracking-tight">
                                {company.name}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                RUC {company.ruc}
                            </p>
                        </div>
                    </header>

                    <div className="flex flex-col gap-1.5 sm:w-72">
                        <Label htmlFor="femo-company">Empresa</Label>
                        <Select
                            value={company.slug}
                            onValueChange={changeCompany}
                        >
                            <SelectTrigger id="femo-company" className="w-full">
                                <SelectValue placeholder="Selecciona una empresa" />
                            </SelectTrigger>
                            <SelectContent>
                                {companies.map((option) => (
                                    <SelectItem
                                        key={option.slug}
                                        value={option.slug}
                                    >
                                        {option.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <EmployeesFilters
                    filters={filters}
                    workspaces={workspaces}
                    onChange={applyFilters}
                />

                <Deferred data="data" fallback={<TableSkeleton />}>
                    {data && (
                        <div className="flex flex-col gap-2">
                            <p className="text-sm text-muted-foreground">
                                {data.meta.total === 1
                                    ? '1 empleado'
                                    : `${data.meta.total} empleados`}
                                {hasActiveFilters(filters) &&
                                    ' coinciden con los filtros'}
                            </p>
                            <EmployeesTable
                                employees={data}
                                companySlug={company.slug}
                                sort={filters.sort}
                                direction={filters.direction}
                                onSortChange={handleSortChange}
                                isRefreshing={isRefreshing}
                                emptyMessage={
                                    hasActiveFilters(filters)
                                        ? 'Ningún empleado coincide con los filtros.'
                                        : 'No hay empleados registrados.'
                                }
                                actions={(employee) => (
                                    <button
                                        type="button"
                                        onClick={() => openFemoDialog(employee)}
                                        className="inline-flex text-muted-foreground hover:text-foreground"
                                        aria-label={`Evaluación FEMO de ${employee.full_name}`}
                                        title="Evaluación FEMO"
                                    >
                                        <ClipboardList className="size-4" />
                                    </button>
                                )}
                            />
                        </div>
                    )}
                </Deferred>

                <FemoFormDialog
                    company={company}
                    employee={femoEmployee}
                    open={isFemoDialogOpen}
                    onOpenChange={setIsFemoDialogOpen}
                />
            </div>
        </>
    );
}
