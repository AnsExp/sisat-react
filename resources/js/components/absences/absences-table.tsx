import { Link } from '@inertiajs/react';
import { FileText, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import AbsenceController from '@/actions/App/Http/Controllers/AbsenceController';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import DataPagination from '@/components/data-pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatRange } from '@/components/vulnerability-groups/date-range';
import { useCan } from '@/hooks/use-can';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { cn } from '@/lib/utils';
import { document } from '@/routes';
import { employee as absencesOfEmployee } from '@/routes/absences';
import type { Absence, AbsenceCauseOption, Employee, Paginated } from '@/types';
import { formatDays } from './absence-format';
import AbsenceFormDialog from './absence-form-dialog';

type AbsencesTableProps = {
    absences: Paginated<Absence>;
    /** Shows the employee column (the list of the whole company). */
    showEmployee?: boolean;
    isRefreshing?: boolean;
    emptyMessage: string;
    /** Causes for the edit form; without them the absences are read only. */
    causes?: AbsenceCauseOption[];
    /** Employee of every absence, when they do not come with theirs. */
    employee?: Employee;
};

/**
 * Absences with their days, cause, diagnosis and documents. The name of the
 * employee leads to all their absences. With the causes, each absence can
 * be edited or deleted, as the permissions of the user allow.
 */
export default function AbsencesTable({
    absences,
    showEmployee = false,
    isRefreshing = false,
    emptyMessage,
    causes,
    employee,
}: AbsencesTableProps) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp('data', 'page');
    const can = useCan();
    const [editing, setEditing] = useState<Absence | null>(null);
    const [deleting, setDeleting] = useState<Absence | null>(null);
    const canUpdate = !!causes && can('update.absences');
    const canOpenDocuments = can('read.medical-documents');
    const canDestroy = !!causes && can('destroy.absences');
    const hasActions = canUpdate || canDestroy;
    const isBusy = isLoading || isRefreshing;
    const columnCount = (showEmployee ? 5 : 4) + (hasActions ? 1 : 0);
    const ownerOf = (absence: Absence) => absence.employee ?? employee;
    const editingOwner = editing ? ownerOf(editing) : undefined;
    const deletingOwner = deleting ? ownerOf(deleting) : undefined;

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
                            {hasActions && (
                                <TableHead className="px-4">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            )}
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
                                                    absence.employee.key,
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
                                        {absence.documents?.length &&
                                        !canOpenDocuments ? (
                                            <span className="text-sm text-muted-foreground">
                                                {absence.documents.length === 1
                                                    ? '1 documento'
                                                    : `${absence.documents.length} documentos`}
                                            </span>
                                        ) : absence.documents?.length ? (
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
                                    {hasActions && (
                                        <TableCell className="px-4 text-right">
                                            <div className="inline-flex items-center gap-3">
                                                {canUpdate && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        type="button"
                                                        onClick={() =>
                                                            setEditing(absence)
                                                        }
                                                        aria-label="Editar ausencia"
                                                        className="size-8 text-muted-foreground"
                                                    >
                                                        <Pencil className="size-4" />
                                                    </Button>
                                                )}
                                                {canDestroy && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        type="button"
                                                        onClick={() =>
                                                            setDeleting(absence)
                                                        }
                                                        aria-label="Eliminar ausencia"
                                                        className="size-8 text-destructive hover:text-destructive"
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                )}
                                            </div>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            {causes && editing && editingOwner && (
                <AbsenceFormDialog
                    key={editing.id}
                    open
                    onOpenChange={(open) => !open && setEditing(null)}
                    causes={causes}
                    employee={editingOwner}
                    absence={editing}
                />
            )}

            {deleting && deletingOwner && (
                <ConfirmDeleteDialog
                    form={AbsenceController.destroy.form({
                        employee: deletingOwner.key,
                        absence: deleting.id,
                    })}
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    title="Eliminar ausencia"
                    description={`¿Eliminar la ausencia del ${formatRange({ from: deleting.starts_on, to: deleting.ends_on })} de ${deletingOwner.full_name}? Sus documentos dejan de estar vinculados a la ausencia, pero los archivos se conservan como evidencia.`}
                />
            )}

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
