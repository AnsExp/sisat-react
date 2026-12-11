import { Deferred, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { LayoutDashboard, Plus, Upload } from 'lucide-react';
import { useCallback, useState } from 'react';
import EmployeeFormDialog from '@/components/employees/employee-form-dialog';
import EmployeeImportDialog from '@/components/employees/employee-import-dialog';
import EmployeesFilters from '@/components/employees/employees-filters';
import EmployeesTable from '@/components/employees/employees-table';
import Heading from '@/components/heading';
import CompaniesTableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import {
    index as companiesIndex,
    show as companiesShow,
} from '@/routes/companies';
import employees, { index as employeesIndex } from '@/routes/employees';
import type {
    Company,
    Employee,
    EmployeeFilters,
    EmployeeSort,
    Paginated,
    Workspace,
} from '@/types';

type IndexProps = {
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
    company,
    filters: appliedFilters,
    workspaces,
    data,
}: IndexProps) {
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);
    const [isImportDialogOpen, setIsImportDialogOpen] = useState(false);
    const [filters, setFilters] = useState<EmployeeFilters>(appliedFilters);
    const [isRefreshing, setIsRefreshing] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Empresas', href: companiesIndex() },
            { title: company.name, href: companiesShow(company.slug) },
            { title: 'Empleados', href: employeesIndex(company.slug) },
        ],
    });

    const applyFilters = useCallback(
        (nextFilters: EmployeeFilters) => {
            setFilters(nextFilters);

            // The page is not sent, so every filter change starts on page 1.
            router.get(
                employeesIndex(company.slug).url,
                filtersQuery(nextFilters),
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

    return (
        <>
            <Head title={`Empleados - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Empleados"
                        description={`Empleados registrados en ${company.name}`}
                    />
                    <div className="flex gap-2">
                        <EmployeeImportDialog
                            company={company}
                            open={isImportDialogOpen}
                            onOpenChange={setIsImportDialogOpen}
                            trigger={
                                <Button variant="outline">
                                    <Upload />
                                    Importar
                                </Button>
                            }
                        />
                        <Button variant={'outline'} asChild>
                            <Link href={employees.dashboard(company)}>
                                <LayoutDashboard />
                                Dashboard
                            </Link>
                        </Button>
                        <EmployeeFormDialog
                            workspaces={workspaces}
                            open={isCreateDialogOpen}
                            onOpenChange={setIsCreateDialogOpen}
                            trigger={
                                <Button>
                                    <Plus />
                                    Nuevo empleado
                                </Button>
                            }
                        />
                    </div>
                </div>

                <EmployeesFilters
                    filters={filters}
                    workspaces={workspaces}
                    onChange={applyFilters}
                />

                <Deferred data="data" fallback={<CompaniesTableSkeleton />}>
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
                            />
                        </div>
                    )}
                </Deferred>
            </div>
        </>
    );
}
