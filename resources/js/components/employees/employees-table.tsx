import { Link } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import DataPagination from '@/components/data-pagination';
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
import { show as employeesShow } from '@/routes/employees';
import type { Employee, Paginated } from '@/types';

type EmployeesTableProps = {
    employees: Paginated<Employee>;
    /** Slug of the company, used to link each employee to its page. */
    companySlug: string;
    propName?: string;
    pageName?: string;
};

export default function EmployeesTable({
    employees,
    companySlug,
    propName = 'data',
    pageName = 'page',
}: EmployeesTableProps) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        propName,
        pageName,
    );

    return (
        <div className="flex flex-col gap-4">
            <div
                className={cn(
                    'rounded-xl border transition-opacity',
                    isLoading && 'opacity-50',
                )}
                aria-busy={isLoading}
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="px-4">Nombre</TableHead>
                            <TableHead className="px-4">Cédula</TableHead>
                            <TableHead className="px-4">Email</TableHead>
                            <TableHead className="px-4">Teléfono</TableHead>
                            <TableHead className="px-4">Género</TableHead>
                            <TableHead className="px-4">
                                <span className="sr-only">Acciones</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {employees.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={6}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    No hay empleados registrados.
                                </TableCell>
                            </TableRow>
                        ) : (
                            employees.data.map((employee) => (
                                <TableRow key={employee.id}>
                                    <TableCell className="px-4 font-medium">
                                        {employee.full_name}
                                    </TableCell>
                                    <TableCell className="px-4 tabular-nums">
                                        {employee.id_card}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {employee.email || '—'}
                                    </TableCell>
                                    <TableCell className="px-4 tabular-nums">
                                        {employee.phone || '—'}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {employee.gender_label || '—'}
                                    </TableCell>
                                    <TableCell className="px-4 text-right">
                                        <Link
                                            href={employeesShow({
                                                company: companySlug,
                                                employee: employee,
                                            })}
                                            className="inline-flex text-muted-foreground hover:text-foreground"
                                            aria-label={`Ver ${employee.full_name}`}
                                            prefetch
                                        >
                                            <Eye className="size-4" />
                                        </Link>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            <DataPagination
                meta={employees.meta}
                pageUrl={pageUrl}
                onPageChange={goToPage}
                disabled={isLoading}
            />
        </div>
    );
}
