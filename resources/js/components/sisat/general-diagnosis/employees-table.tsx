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
import type { DiagnosisFilter } from './types';
import { Employee } from '@/types';

type EmployeesTableProps = {
    employees: Employee[];
    filter: DiagnosisFilter;
    /** Called with the employee whose documents are listed. */
    onShowDocuments: (employee: Employee) => void;
    /** Called with the employee whose diagnosis is uploaded. */
    onUploadDiagnosis: (employee: Employee) => void;
};

const columnCount = 5;

/**
 * Employees of the company with the state of their diagnosis, filtered by it.
 */
export default function EmployeesTable({
    employees,
    filter,
    onShowDocuments,
    onUploadDiagnosis,
}: EmployeesTableProps) {
    return (
        <div className="flex flex-col gap-4">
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
                                    // const badge =
                                    //     statusBadges[employee.status];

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
                                                {employee.workspace?.name}
                                            </TableCell>
                                            <TableCell className="px-4">
                                                {employee.position?.name}
                                            </TableCell>
                                            <TableCell className="px-4">
                                                {/* <Badge
                                                    variant="outline"
                                                    className={badge.className}
                                                >
                                                    {badge.label}
                                                </Badge> */}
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
