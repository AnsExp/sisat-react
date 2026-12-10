import { Download, FileText, Layers, LayoutGrid, Upload } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { MappedProcess } from './types';

type ProcessesTableProps = {
    processes: MappedProcess[];
    /** Called with the process whose map will be uploaded. */
    onUploadMap: (process: MappedProcess) => void;
};

function EmptyProcesses() {
    return (
        <div className="flex flex-col items-center gap-2 px-6 py-12 text-center">
            <div className="rounded-lg bg-muted p-3 text-muted-foreground">
                <LayoutGrid className="size-5" />
            </div>
            <p className="font-medium">Aún no hay procesos</p>
            <p className="text-sm text-muted-foreground">
                Usa «Nuevo proceso» para comenzar el mapeo.
            </p>
        </div>
    );
}

/**
 * Processes registered by the company, each with the state of its map.
 *
 * Visual only: "Descargar" does not download the document yet.
 */
export default function ProcessesTable({
    processes,
    onUploadMap,
}: ProcessesTableProps) {
    return (
        <Card className="gap-0 py-0">
            <CardHeader className="flex flex-row items-center justify-between gap-4 border-b px-5 py-4">
                <div className="flex flex-col gap-1">
                    <CardTitle>Procesos registrados</CardTitle>
                    <CardDescription>
                        {processes.length}{' '}
                        {processes.length === 1 ? 'registro' : 'registros'}
                    </CardDescription>
                </div>
                <Badge variant="secondary">Listado</Badge>
            </CardHeader>

            <CardContent className="px-0">
                {processes.length === 0 ? (
                    <EmptyProcesses />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-5">Proceso</TableHead>
                                <TableHead className="px-5">
                                    Mapa del proceso
                                </TableHead>
                                <TableHead className="px-5">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {processes.map((process) => (
                                <TableRow key={process.id}>
                                    <TableCell className="px-5">
                                        <div className="flex items-center gap-3">
                                            <div className="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-muted text-muted-foreground">
                                                <Layers className="size-4" />
                                            </div>
                                            <div className="min-w-0">
                                                <div className="truncate font-medium">
                                                    {process.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    Proceso registrado
                                                </div>
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell className="px-5">
                                        {process.process_map ? (
                                            <span className="flex items-center gap-2 text-sm">
                                                <FileText className="size-4 text-muted-foreground" />
                                                <span className="max-w-56 truncate">
                                                    {
                                                        process.process_map
                                                            .filename
                                                    }
                                                </span>
                                            </span>
                                        ) : (
                                            <Badge
                                                variant="outline"
                                                className="border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-400"
                                            >
                                                Pendiente
                                            </Badge>
                                        )}
                                    </TableCell>
                                    <TableCell className="px-5">
                                        <div className="flex justify-end">
                                            {process.process_map ? (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                >
                                                    <Download />
                                                    Descargar
                                                </Button>
                                            ) : (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        onUploadMap(process)
                                                    }
                                                >
                                                    <Upload />
                                                    Subir mapa
                                                </Button>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
