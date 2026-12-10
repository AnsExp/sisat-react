import { FileUp, History } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type {
    DiagnosedEmployee,
    DiagnosisFilter,
    DiagnosisStatus,
} from './types';

type EmployeesTableProps = {
    employees: DiagnosedEmployee[];
    filter: DiagnosisFilter;
    onFilterChange: (filter: DiagnosisFilter) => void;
    /** Called with the employee whose documents are listed. */
    onShowDocuments: (employee: DiagnosedEmployee) => void;
    /** Called with the employee whose diagnosis is uploaded. */
    onUploadDiagnosis: (employee: DiagnosedEmployee) => void;
};

const statusBadges: Record<
    DiagnosisStatus,
    { label: string; className: string }
> = {
    current: {
        label: 'Vigente',
        className:
            'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    },
    expiring: {
        label: 'Por vencer',
        className:
            'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-400',
    },
    missing: {
        label: 'Sin diagnóstico',
        className:
            'border-red-500/40 bg-red-500/10 text-red-700 dark:text-red-400',
    },
};

const columnCount = 5;

/**
 * Employees of the company with the state of their diagnosis, filtered by it.
 */
export default function EmployeesTable({
    employees,
    filter,
    onFilterChange,
    onShowDocuments,
    onUploadDiagnosis,
}: EmployeesTableProps) {
    return (
        <div className="flex flex-col gap-4">
            <ToggleGroup
                type="single"
                variant="outline"
                size="sm"
                value={filter}
                onValueChange={(value) => {
                    if (value) {
                        onFilterChange(value as DiagnosisFilter);
                    }
                }}
                className="self-start"
            >
                <ToggleGroupItem value="all">Todos</ToggleGroupItem>
                <ToggleGroupItem value="diagnosed">
                    Diagnosticados
                </ToggleGroupItem>
                <ToggleGroupItem value="undiagnosed">
                    Sin diagnosticar
                </ToggleGroupItem>
            </ToggleGroup>

            <Card className="py-0">
                <CardContent className="px-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-4">Nombre</TableHead>
                                <TableHead className="px-4">Área</TableHead>
                                <TableHead className="px-4">Cargo</TableHead>
                                <TableHead className="px-4">
                                    Diagnóstico
                                </TableHead>
                                <TableHead className="px-4">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {employees.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={columnCount}
                                        className="h-24 text-center text-muted-foreground"
                                    >
                                        {filter === 'all'
                                            ? 'Aún no hay trabajadores. Regístralos en la ficha de la empresa para cargar diagnósticos.'
                                            : 'Ningún trabajador en este filtro.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                employees.map((employee) => {
                                    const badge =
                                        statusBadges[employee.status];

                                    return (
                                        <TableRow key={employee.id}>
                                            <TableCell className="px-4">
                                                <div className="flex flex-col">
                                                    <span className="font-medium">
                                                        {employee.full_name}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground tabular-nums">
                                                        {employee.id_card}
                                                    </span>
                                                </div>
                                            </TableCell>
                                            <TableCell className="px-4">
                                                {employee.workspace}
                                            </TableCell>
                                            <TableCell className="px-4">
                                                {employee.position}
                                            </TableCell>
                                            <TableCell className="px-4">
                                                <Badge
                                                    variant="outline"
                                                    className={badge.className}
                                                >
                                                    {badge.label}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="px-4">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title="Historial de documentos"
                                                        aria-label={`Historial de documentos de ${employee.full_name}`}
                                                        onClick={() =>
                                                            onShowDocuments(
                                                                employee,
                                                            )
                                                        }
                                                    >
                                                        <History />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title="Subir diagnóstico"
                                                        aria-label={`Subir diagnóstico de ${employee.full_name}`}
                                                        onClick={() =>
                                                            onUploadDiagnosis(
                                                                employee,
                                                            )
                                                        }
                                                    >
                                                        <FileUp />
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    );
                                })
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    );
}
