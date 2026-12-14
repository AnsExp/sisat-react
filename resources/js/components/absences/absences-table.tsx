import { Link } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import DataPagination from '@/components/data-pagination';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatRange } from '@/components/vulnerability-groups/date-range';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { cn } from '@/lib/utils';
import { document } from '@/routes';
import { employee as absencesOfEmployee } from '@/routes/absences';
import type { Absence, Paginated } from '@/types';
import { formatDays } from './absence-format';

type AbsencesTableProps = {
    absences: Paginated<Absence>;
    /** Shows the employee column (the list of the whole company). */
    showEmployee?: boolean;
    isRefreshing?: boolean;
    emptyMessage: string;
};

/**
 * Absences with their days, cause, diagnosis and documents. The name of the
 * employee leads to all their absences.
 */
export default function AbsencesTable({
    absences,
    showEmployee = false,
    isRefreshing = false,
    emptyMessage,
}: AbsencesTableProps) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp('data', 'page');
    const isBusy = isLoading || isRefreshing;
    const columnCount = showEmployee ? 5 : 4;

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
                            {showEmployee && (
                                <TableHead className="px-4">Empleado</TableHead>
                            )}
                            <TableHead className="px-4">Fechas</TableHead>
                            <TableHead className="px-4 text-right">
                                Días
                            </TableHead>
                            <TableHead className="px-4">
                                Causa y diagnóstico
                            </TableHead>
                            <TableHead className="px-4">Documentos</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {absences.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={columnCount}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    {emptyMessage}
                                </TableCell>
                            </TableRow>
                        ) : (
                            absences.data.map((absence) => (
                                <TableRow
                                    key={absence.id}
                                    className="align-top"
                                >
                                    {showEmployee && absence.employee && (
                                        <TableCell className="px-4">
                                            <Link
                                                href={absencesOfEmployee(
                                                    absence.employee.id_card,
                                                )}
                                                className="font-medium hover:underline"
                                            >
                                                {absence.employee.full_name}
                                            </Link>
                                            <span className="block text-xs text-muted-foreground tabular-nums">
                                                {absence.employee.id_card} ·{' '}
                                                {absence.employee.workspace
                                                    ?.name ?? 'Sin área'}
                                            </span>
                                        </TableCell>
                                    )}
                                    <TableCell className="px-4 tabular-nums">
                                        {formatRange({
                                            from: absence.starts_on,
                                            to: absence.ends_on,
                                        })}
                                    </TableCell>
                                    <TableCell className="px-4 text-right tabular-nums">
                                        {formatDays(absence.days)}
                                    </TableCell>
                                    <TableCell className="max-w-80 px-4 whitespace-normal">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <span>{absence.cause_label}</span>
                                            {absence.is_medical && (
                                                <Badge variant="secondary">
                                                    Médica
                                                </Badge>
                                            )}
                                            {absence.diagnosis_code && (
                                                <Badge
                                                    variant="outline"
                                                    className="font-mono"
                                                >
                                                    {absence.diagnosis_code}
                                                </Badge>
                                            )}
                                        </div>
                                        {absence.notes && (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {absence.notes}
                                            </p>
                                        )}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {absence.documents?.length ? (
                                            <ul className="flex flex-col gap-1">
                                                {absence.documents.map(
                                                    (file) => (
                                                        <li key={file.id}>
                                                            <a
                                                                href={
                                                                    document(
                                                                        file,
                                                                    ).url
                                                                }
                                                                className="inline-flex items-center gap-1 text-sm hover:underline"
                                                            >
                                                                <FileText className="size-3.5 shrink-0" />
                                                                <span className="max-w-48 truncate">
                                                                    {
                                                                        file.filename
                                                                    }
                                                                </span>
                                                            </a>
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        ) : (
                                            <span className="text-sm text-muted-foreground">
                                                Sin documentos
                                            </span>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            {absences.meta.last_page > 1 && (
                <DataPagination
                    meta={absences.meta}
                    pageUrl={pageUrl}
                    onPageChange={goToPage}
                    disabled={isBusy}
                />
            )}
        </div>
    );
}
