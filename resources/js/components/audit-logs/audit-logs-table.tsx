import { Eye } from 'lucide-react';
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
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';
import { formatDateTime } from './audit-log-format';
import type { AuditLog } from './types';

const actionVariant = {
    created: 'default',
    updated: 'secondary',
    deleted: 'destructive',
    restored: 'outline',
} as const;

export default function AuditLogsTable({
    logs,
    onShow,
}: {
    logs: Paginated<AuditLog>;
    onShow: (log: AuditLog) => void;
}) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp('data', 'page');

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
                            <TableHead className="px-4">Fecha</TableHead>
                            <TableHead className="px-4">Usuario</TableHead>
                            <TableHead className="px-4">Acción</TableHead>
                            <TableHead className="px-4">Registro</TableHead>
                            <TableHead className="px-4">
                                <span className="sr-only">Detalle</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {logs.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={5}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    No hay movimientos registrados.
                                </TableCell>
                            </TableRow>
                        ) : (
                            logs.data.map((log) => (
                                <TableRow key={log.id}>
                                    <TableCell className="px-4 text-sm tabular-nums">
                                        {formatDateTime(log.created_at)}
                                    </TableCell>
                                    <TableCell className="px-4 text-sm">
                                        {log.user ?? (
                                            <span className="text-muted-foreground">
                                                Usuario eliminado
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        <Badge
                                            variant={actionVariant[log.action]}
                                        >
                                            {log.action_label}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="px-4 text-sm">
                                        {log.table_label}{' '}
                                        <span className="text-muted-foreground tabular-nums">
                                            #{log.record_id}
                                        </span>
                                    </TableCell>
                                    <TableCell className="px-4">
                                        <div className="flex justify-end">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                type="button"
                                                onClick={() => onShow(log)}
                                                aria-label="Ver cambios"
                                                className="size-8"
                                            >
                                                <Eye />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            <DataPagination
                meta={logs.meta}
                pageUrl={pageUrl}
                onPageChange={goToPage}
                disabled={isLoading}
            />
        </div>
    );
}
