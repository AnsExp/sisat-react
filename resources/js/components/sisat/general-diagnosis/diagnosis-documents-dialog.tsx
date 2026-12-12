import { Download, FileText } from 'lucide-react';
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
import { Document, Employee } from '@/types';
import { Link } from '@inertiajs/react';
import { document as documentRoute } from '@/routes';

type DiagnosisDocumentsDialogProps = {
    employee: Employee | null;
    /** Name of the diagnosis in the title. */
    diagnosisName: string;
    documents: Document[];
    onClose: () => void;
};

const dateFormatter = new Intl.DateTimeFormat('es', {
    dateStyle: 'short',
    timeStyle: 'short',
});

function shorten(text: string, maxLength: number): string {
    return text.length > maxLength ? `${text.slice(0, maxLength)}…` : text;
}

export default function DiagnosisDocumentsDialog({
    employee,
    diagnosisName,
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
                        Historial de documentos de {diagnosisName}
                    </DialogTitle>
                    <DialogDescription>
                        Documentos subidos para el trabajador, del más reciente
                        al más antiguo.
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
                                        Este trabajador aún no tiene documentos.
                                        Súbelos desde la tabla de trabajadores.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                documents.map((document) => (
                                    <TableRow key={document.id}>
                                        <TableCell className="px-3 tabular-nums">
                                            {dateFormatter.format(
                                                new Date(
                                                    document?.created_at ?? '',
                                                ),
                                            )}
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
                                                    asChild
                                                    variant="ghost"
                                                    size="icon"
                                                    title="Descargar"
                                                    aria-label={`Descargar ${document.filename}`}
                                                >
                                                    <Link
                                                        href={documentRoute(
                                                            document,
                                                        )}
                                                        target="_blank"
                                                    >
                                                        <Download size={16} />
                                                    </Link>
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
