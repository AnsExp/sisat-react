import { Download, FileText } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import EmployeeSummary from './employee-summary';
import { evaluationTypeLabels } from './types';
import type { DiagnosedEmployee, DiagnosisDocument } from './types';

type DiagnosisDocumentsDialogProps = {
    /** Employee whose documents are listed; closed while it is null. */
    employee: DiagnosedEmployee | null;
    documents: DiagnosisDocument[];
    onClose: () => void;
};

const dateFormatter = new Intl.DateTimeFormat('es', {
    dateStyle: 'short',
    timeStyle: 'short',
});

/** Cuts the text with an ellipsis after the given length. */
function shorten(text: string, maxLength: number): string {
    return text.length > maxLength ? `${text.slice(0, maxLength)}…` : text;
}

/**
 * History of the diagnosis documents of an employee, newest first.
 *
 * Visual only: "Descargar" does not download the document yet.
 */
export default function DiagnosisDocumentsDialog({
    employee,
    documents,
    onClose,
}: DiagnosisDocumentsDialogProps) {
    return (
        <Dialog
            open={employee !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>
                        Historial de documentos de diagnóstico
                    </DialogTitle>
                    <DialogDescription>
                        Documentos subidos para el trabajador, del más
                        reciente al más antiguo.
                    </DialogDescription>
                </DialogHeader>

                {employee && <EmployeeSummary employee={employee} />}

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-3">Fecha</TableHead>
                                <TableHead className="px-3">
                                    Tipo de examen
                                </TableHead>
                                <TableHead className="px-3">Archivo</TableHead>
                                <TableHead className="px-3">
                                    Firma de seguridad
                                </TableHead>
                                <TableHead className="px-3">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {documents.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="h-24 text-center text-muted-foreground"
                                    >
                                        Este trabajador aún no tiene
                                        documentos. Súbelos desde la tabla de
                                        trabajadores.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                documents.map((document) => (
                                    <TableRow key={document.id}>
                                        <TableCell className="px-3 tabular-nums">
                                            {dateFormatter.format(
                                                new Date(document.created_at),
                                            )}
                                        </TableCell>
                                        <TableCell className="px-3">
                                            <Badge variant="secondary">
                                                {document.type
                                                    ? evaluationTypeLabels[
                                                          document.type
                                                      ]
                                                    : 'Sin especificar'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="px-3">
                                            <span
                                                className="flex items-center gap-2"
                                                title={document.filename}
                                            >
                                                <FileText className="size-4 shrink-0 text-muted-foreground" />
                                                {shorten(document.filename, 30)}
                                            </span>
                                        </TableCell>
                                        <TableCell className="px-3">
                                            <span
                                                className="font-mono text-xs text-muted-foreground"
                                                title={document.sha256}
                                            >
                                                {shorten(document.sha256, 16)}
                                            </span>
                                        </TableCell>
                                        <TableCell className="px-3">
                                            <div className="flex justify-end">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    title="Descargar"
                                                    aria-label={`Descargar ${document.filename}`}
                                                >
                                                    <Download />
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>
            </DialogContent>
        </Dialog>
    );
}
