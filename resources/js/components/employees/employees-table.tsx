import { Link } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ArrowUpDown, Eye } from 'lucide-react';
import type { ReactNode } from 'react';
import DataPagination from '@/components/data-pagination';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { ageFrom } from '@/lib/age';
import { cn } from '@/lib/utils';
import FemoStatus from '@/components/employees/femo-status';
import { show as employeesShow } from '@/routes/employees';
import type { Employee, EmployeeSort, Paginated, SortDirection } from '@/types';

type EmployeesTableProps = {
    employees: Paginated<Employee>;
    /** Slug of the company, used to link each employee to its page. */
    companySlug: string;
    sort: EmployeeSort;
    direction: SortDirection;
    /** Called with the column to sort by; the parent toggles the direction. */
    onSortChange: (sort: EmployeeSort) => void;
    /** The list is being reloaded by a filter or sort change. */
    isRefreshing?: boolean;
    emptyMessage?: string;
    propName?: string;
    pageName?: string;
    /** Extra buttons shown in the actions column, before the view link. */
    actions?: (employee: Employee) => ReactNode;
};

const registeredAtFormatter = new Intl.DateTimeFormat('es', {
    dateStyle: 'medium',
});

const columnCount = 8;

function SortableHead({
    column,
    sort,
    direction,
    onSortChange,
    children,
}: {
    column: EmployeeSort;
    sort: EmployeeSort;
    direction: SortDirection;
    onSortChange: (sort: EmployeeSort) => void;
    children: ReactNode;
}) {
    const isActive = sort === column;
    const Icon = !isActive
        ? ArrowUpDown
        : direction === 'asc'
          ? ArrowUp
          : ArrowDown;

    return (
        <TableHead
            className="px-4"
            aria-sort={
                isActive
                    ? direction === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none'
            }
        >
            <Button
                variant="ghost"
                size="sm"
                type="button"
                onClick={() => onSortChange(column)}
                className={cn(
                    '-mx-2 h-7 gap-1.5 px-2',
                    !isActive && 'text-muted-foreground',
                )}
            >
                {children}
                <Icon className="size-3.5" />
            </Button>
        </TableHead>
    );
}

function Muted({ children }: { children: ReactNode }) {
    return <span className="text-muted-foreground">{children}</span>;
}

export default function EmployeesTable({
    employees,
    sort,
    direction,
    onSortChange,
    isRefreshing = false,
    emptyMessage = 'No hay empleados registrados.',
    propName = 'data',
    pageName = 'page',
    actions,
}: EmployeesTableProps) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        propName,
        pageName,
    );
    const isBusy = isLoading || isRefreshing;
    const sortProps = { sort, direction, onSortChange };

    return (
        <div className="flex flex-col gap-4">
            <div
                className={cn(
                    'rounded-xl border transition-opacity',
                    isBusy && 'opacity-50',
                )}
                aria-busy={isBusy}
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <SortableHead column="name" {...sortProps}>
                                Nombre
                            </SortableHead>
                            <SortableHead column="age" {...sortProps}>
                                Edad
                            </SortableHead>
                            <TableHead className="px-4">Área y cargo</TableHead>
                            <TableHead className="px-4">FEMO</TableHead>
                            <TableHead className="px-4">Género</TableHead>
                            <TableHead className="px-4">Contacto</TableHead>
                            <SortableHead column="created_at" {...sortProps}>
                                Registro
                            </SortableHead>
                            <TableHead className="px-4">
                                <span className="sr-only">Acciones</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {employees.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={columnCount}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    {emptyMessage}
                                </TableCell>
                            </TableRow>
                        ) : (
                            employees.data.map((employee) => {
                                const age = ageFrom(employee.birthday);

                                return (
                                    <TableRow key={employee.id}>
                                        <TableCell className="px-4 font-medium">
                                            <div className="flex flex-col">
                                                <span>
                                                    {employee.full_name}
                                                </span>
                                                <span className="text-xs text-muted-foreground tabular-nums">
                                                    {employee.id_card}
                                                </span>
                                            </div>
                                        </TableCell>
                                        <TableCell className="px-4 tabular-nums">
                                            {age ?? <Muted>—</Muted>}
                                        </TableCell>
                                        <TableCell className="px-4">
                                            {employee.workspace ? (
                                                <div className="flex flex-col">
                                                    <span>
                                                        {
                                                            employee.workspace
                                                                .name
                                                        }
                                                    </span>
                                                    <span className="text-xs text-muted-foreground">
                                                        {employee.position
                                                            ?.name ??
                                                            'Sin cargo'}
                                                    </span>
                                                </div>
                                            ) : (
                                                <Muted>Sin área</Muted>
                                            )}
                                        </TableCell>
                                        <TableCell className="px-4">
                                            <FemoStatus employee={employee} />
                                        </TableCell>
                                        <TableCell className="px-4">
                                            {employee.gender_label ?? (
                                                <Muted>—</Muted>
                                            )}
                                        </TableCell>
                                        <TableCell className="px-4">
                                            {employee.email ||
                                            employee.phone ? (
                                                <div className="flex flex-col">
                                                    {employee.email && (
                                                        <span>
                                                            {employee.email}
                                                        </span>
                                                    )}
                                                    {employee.phone && (
                                                        <span className="text-xs text-muted-foreground tabular-nums">
                                                            {employee.phone}
                                                        </span>
                                                    )}
                                                </div>
                                            ) : (
                                                <Muted>—</Muted>
                                            )}
                                        </TableCell>
                                        <TableCell className="px-4 whitespace-nowrap text-muted-foreground">
                                            {employee.created_at
                                                ? registeredAtFormatter.format(
                                                      new Date(
                                                          employee.created_at,
                                                      ),
                                                  )
                                                : '—'}
                                        </TableCell>
                                        <TableCell className="px-4 text-right">
                                            <div className="inline-flex items-center gap-2">
                                                {actions?.(employee)}
                                                <Link
                                                    href={employeesShow(
                                                        employee,
                                                    )}
                                                    className="inline-flex text-muted-foreground hover:text-foreground"
                                                    aria-label={`Ver ${employee.full_name}`}
                                                    prefetch
                                                >
                                                    <Eye className="size-4" />
                                                </Link>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                );
                            })
                        )}
                    </TableBody>
                </Table>
            </div>

            <DataPagination
                meta={employees.meta}
                pageUrl={pageUrl}
                onPageChange={goToPage}
                disabled={isBusy}
            />
        </div>
    );
}
