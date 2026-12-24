import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import {
    Download,
    FileText,
    Layers,
    LayoutGrid,
    Trash2,
    Upload,
} from 'lucide-react';
import DataPagination from '@/components/data-pagination';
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
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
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
import type { Paginated } from '@/types';
import type { MappedProcess } from './types';
import { document } from '@/routes';

type ProcessesTableProps = {
    processes: Paginated<MappedProcess>;
    /** Name of the paginated prop, reloaded alone when the page changes. */
    propName?: string;
    pageName?: string;
    /** Called with the process whose map will be uploaded. */
    onUploadMap: (process: MappedProcess) => void;
    /** Called with the process to delete. */
    onDelete: (process: MappedProcess) => void;
};

function EmptyProcesses() {
    const canRecord = useCanRecordActivity();

    return (
        <Empty>
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <LayoutGrid />
                </EmptyMedia>
                <EmptyTitle>Aún no hay procesos</EmptyTitle>
                {canRecord && (
                    <EmptyDescription>
                        Usa «Nuevo proceso» para comenzar el mapeo.
                    </EmptyDescription>
                )}
            </EmptyHeader>
        </Empty>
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
    onDelete,
    propName = 'pagination',
    pageName = 'page',
}: ProcessesTableProps) {
    const canRecord = useCanRecordActivity();
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        propName,
        pageName,
    );

    return (
        <Card
            className={cn(
                'gap-0 py-0 transition-opacity',
                isLoading && 'opacity-50',
            )}
            aria-busy={isLoading}
        >
            <CardHeader className="flex flex-row items-center justify-between gap-4 border-b px-5 py-4">
                <div className="flex flex-col gap-1">
                    <CardTitle>Procesos registrados</CardTitle>
                    <CardDescription>
                        {processes.meta.total}{' '}
                        {processes.meta.total === 1 ? 'registro' : 'registros'}
                    </CardDescription>
                </div>
                <Badge variant="secondary">Listado</Badge>
            </CardHeader>

            <CardContent className="px-0">
                {processes.meta.total === 0 ? (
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
                            {processes.data.map((process) => (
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
                                                className="border-warning/40 bg-warning/10 text-warning"
                                            >
                                                Pendiente
                                            </Badge>
                                        )}
                                    </TableCell>
                                    <TableCell className="px-5">
                                        <div className="flex justify-end gap-1">
                                            {process.process_map ? (
                                                <Button
                                                    asChild
                                                    variant="ghost"
                                                    size="sm"
                                                >
                                                    <a
                                                        href={
                                                            document(
                                                                process.process_map,
                                                            ).url
                                                        }
                                                    >
                                                        <Download />
                                                        Descargar
                                                    </a>
                                                </Button>
                                            ) : (
                                                canRecord && (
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
                                                )
                                            )}
                                            {canRecord && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    className="text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                                    aria-label={`Eliminar ${process.name}`}
                                                    title="Eliminar"
                                                    onClick={() =>
                                                        onDelete(process)
                                                    }
                                                >
                                                    <Trash2 />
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

            {processes.meta.last_page > 1 && (
                <div className="border-t px-5 py-3">
                    <DataPagination
                        meta={processes.meta}
                        pageUrl={pageUrl}
                        onPageChange={goToPage}
                        disabled={isLoading}
                    />
                </div>
            )}
        </Card>
    );
}
