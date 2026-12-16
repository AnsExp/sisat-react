import { Form } from '@inertiajs/react';
import { Download, FileSpreadsheet, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import EmployeeController from '@/actions/App/Http/Controllers/EmployeeController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Company } from '@/types';

type EmployeeImportDialogProps = {
    /** Company the employees are imported into. */
    company: Company;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
};

type CsvColumn = {
    name: string;
    required: boolean;
    hint: string;
};

const csvColumns: CsvColumn[] = [
    { name: 'primer_nombre', required: true, hint: 'Texto' },
    { name: 'segundo_nombre', required: false, hint: 'Texto' },
    { name: 'primer_apellido', required: true, hint: 'Texto' },
    { name: 'segundo_apellido', required: false, hint: 'Texto' },
    { name: 'cedula', required: true, hint: 'Única por empresa' },
    {
        name: 'fecha_nacimiento',
        required: true,
        hint: 'AAAA-MM-DD o DD/MM/AAAA',
    },
    {
        name: 'fecha_ingreso',
        required: true,
        hint: 'AAAA-MM-DD o DD/MM/AAAA',
    },
    { name: 'telefono', required: false, hint: 'Texto' },
    { name: 'email', required: false, hint: 'Correo válido' },
    { name: 'genero', required: false, hint: 'masculino, femenino u otro' },
];

const sampleRows: string[][] = [
    [
        'Ana',
        'María',
        'Pérez',
        'Gómez',
        '1712345678',
        '1990-05-20',
        '2018-03-01',
        '0991234567',
        'ana@empresa.com',
        'femenino',
    ],
    [
        'Carlos',
        '',
        'Torres',
        '',
        '0923456789',
        '15/08/1985',
        '02/01/2024',
        '',
        '',
        'masculino',
    ],
];

const csvDelimiter = ';';

/**
 * Builds the template file with the header and the sample rows. The BOM
 * lets Excel open the accents correctly.
 */
function downloadTemplate() {
    const lines = [csvColumns.map((column) => column.name), ...sampleRows].map(
        (row) => row.join(csvDelimiter),
    );
    const blob = new Blob(['﻿' + lines.join('\r\n')], {
        type: 'text/csv;charset=utf-8',
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'plantilla-empleados.csv';
    link.click();
    URL.revokeObjectURL(url);
}

/**
 * Dialog that uploads a CSV file with the employees of a company. It shows
 * the expected format and the errors of each invalid row.
 */
export default function EmployeeImportDialog({
    company,
    open,
    onOpenChange,
    trigger,
}: EmployeeImportDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>Importar empleados</DialogTitle>
                    <DialogDescription>
                        Sube un archivo CSV con los empleados de {company.name}.
                        Si alguna fila tiene errores no se importa ningún
                        empleado.
                    </DialogDescription>
                </DialogHeader>

                <div className="flex min-w-0 flex-col gap-3">
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-medium">
                            Formato del archivo
                        </h3>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={downloadTemplate}
                        >
                            <Download />
                            Descargar plantilla
                        </Button>
                    </div>

                    <div className="overflow-x-auto rounded-lg border">
                        <Table className="text-xs">
                            <TableHeader>
                                <TableRow>
                                    {csvColumns.map((column) => (
                                        <TableHead
                                            key={column.name}
                                            className="px-3 font-mono"
                                        >
                                            {column.name}
                                            {column.required && (
                                                <span className="text-destructive">
                                                    *
                                                </span>
                                            )}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {sampleRows.map((row, rowIndex) => (
                                    <TableRow key={rowIndex}>
                                        {row.map((value, columnIndex) => (
                                            <TableCell
                                                key={columnIndex}
                                                className="px-3 text-muted-foreground"
                                            >
                                                {value || '—'}
                                            </TableCell>
                                        ))}
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>

                    <ul className="grid gap-x-4 gap-y-1 text-xs text-muted-foreground sm:grid-cols-2">
                        <li>
                            La primera fila debe contener los nombres de las
                            columnas.
                        </li>
                        <li>
                            Separador: punto y coma (<code>;</code>) o coma (
                            <code>,</code>).
                        </li>
                        <li>
                            Las columnas con{' '}
                            <span className="text-destructive">*</span> son
                            obligatorias.
                        </li>
                        <li>Máximo 1000 empleados y 2 MB por archivo.</li>
                    </ul>

                    <div className="flex flex-wrap gap-1.5">
                        {csvColumns.map((column) => (
                            <Badge
                                key={column.name}
                                variant="outline"
                                className="font-normal"
                            >
                                <span className="font-mono">{column.name}</span>
                                <span className="text-muted-foreground">
                                    · {column.hint}
                                </span>
                            </Badge>
                        ))}
                    </div>
                </div>

                <Form
                    {...EmployeeController.import.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => {
                        const rowErrors = Object.entries(errors)
                            .filter(([key]) => key.startsWith('rows.'))
                            .map(([, message]) => message);

                        return (
                            <>
                                <Field>
                                    <FieldLabel htmlFor="employee-import-file">
                                        <FileSpreadsheet className="size-4" />
                                        Archivo CSV
                                    </FieldLabel>
                                    <Input
                                        id="employee-import-file"
                                        name="file"
                                        type="file"
                                        accept=".csv,text/csv"
                                        required
                                        aria-invalid={
                                            !!errors.file || undefined
                                        }
                                    />
                                    <InputError message={errors.file} />
                                </Field>

                                {rowErrors.length > 0 && (
                                    <div className="rounded-lg border border-destructive/30 bg-destructive/5 p-3">
                                        <p className="flex items-center gap-2 text-sm font-medium text-destructive">
                                            <TriangleAlert className="size-4" />
                                            No se importó ningún empleado.
                                            Corrige estas filas:
                                        </p>
                                        <ul className="mt-2 max-h-40 list-disc space-y-1 overflow-y-auto pl-6 text-xs text-destructive">
                                            {rowErrors.map((message) => (
                                                <li key={message}>{message}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button type="button" variant="outline">
                                            Cancelar
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        Importar
                                    </Button>
                                </DialogFooter>
                            </>
                        );
                    }}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
