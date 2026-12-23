import { Head, setLayoutProps } from '@inertiajs/react';
import { ClipboardCheck, PackageMinus, PackagePlus } from 'lucide-react';
import { useState } from 'react';
import DataPagination from '@/components/data-pagination';
import Heading from '@/components/heading';
import MovementDialog from '@/components/medical-kits/movement-dialog';
import StockBadge from '@/components/medical-kits/stock-badge';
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
import { useCan } from '@/hooks/use-can';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { index as medicalKitsIndex, show } from '@/routes/medical-kits';
import type {
    MedicalKit,
    MedicalKitMovement,
    MedicalKitMovementType,
    Paginated,
} from '@/types';

type ShowProps = {
    kit: MedicalKit;
    movements: Paginated<MedicalKitMovement>;
};

const dateTimeFormatter = new Intl.DateTimeFormat('es', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * Kardex of a medication: what came in, what went out and the balance
 * after each movement, the latest first.
 */
export default function Show({ kit, movements }: ShowProps) {
    const can = useCan();
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        'movements',
        'page',
    );
    const [movementType, setMovementType] =
        useState<MedicalKitMovementType | null>(null);
    const name = `${kit.medication} ${kit.presentation}`;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Dispensario', href: medicalKitsIndex() },
            { title: 'Botiquín', href: medicalKitsIndex() },
            { title: name, href: show(kit.id) },
        ],
    });

    return (
        <>
            <Head title={`Kardex de ${name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title={name}
                        description="Kardex: ingresos, salidas y ajustes."
                    />
                    {can('update.medical-kits') && (
                        <div className="flex flex-wrap gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setMovementType('adjustment')}
                            >
                                <ClipboardCheck />
                                Ajustar
                            </Button>
                            <Button
                                variant="outline"
                                disabled={kit.stock === 0}
                                onClick={() => setMovementType('discharge')}
                            >
                                <PackageMinus />
                                Salida
                            </Button>
                            <Button onClick={() => setMovementType('income')}>
                                <PackagePlus />
                                Ingreso
                            </Button>
                        </div>
                    )}
                </div>

                <dl className="flex flex-wrap items-center gap-x-8 gap-y-3 rounded-xl border bg-card p-4">
                    <div>
                        <dt className="text-xs text-muted-foreground">
                            Stock actual
                        </dt>
                        <dd className="text-2xl font-semibold tabular-nums">
                            {kit.stock}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-xs text-muted-foreground">
                            Stock mínimo
                        </dt>
                        <dd className="text-2xl font-semibold tabular-nums">
                            {kit.min_stock}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-xs text-muted-foreground">
                            Unidad
                        </dt>
                        <dd>{kit.unit}</dd>
                    </div>
                    <div>
                        <dt className="text-xs text-muted-foreground">
                            Estado
                        </dt>
                        <dd>
                            <StockBadge kit={kit} />
                        </dd>
                    </div>
                </dl>

                <div className="rounded-xl border" aria-busy={isLoading}>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-4">Fecha</TableHead>
                                <TableHead className="px-4">
                                    Movimiento
                                </TableHead>
                                <TableHead className="px-4">Detalle</TableHead>
                                <TableHead className="px-4">
                                    Registrado por
                                </TableHead>
                                <TableHead className="px-4 text-right">
                                    Entra
                                </TableHead>
                                <TableHead className="px-4 text-right">
                                    Sale
                                </TableHead>
                                <TableHead className="px-4 text-right">
                                    Saldo
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {movements.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="h-24 text-center text-muted-foreground"
                                    >
                                        Todavía no hay movimientos.
                                    </TableCell>
                                </TableRow>
                            )}
                            {movements.data.map((movement) => (
                                <TableRow key={movement.id}>
                                    <TableCell className="px-4 tabular-nums">
                                        {movement.created_at &&
                                            dateTimeFormatter.format(
                                                new Date(movement.created_at),
                                            )}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        <Badge variant="outline">
                                            {movement.type_label}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="max-w-80 px-4 whitespace-normal">
                                        {movement.notes ?? '—'}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {movement.user ?? '—'}
                                    </TableCell>
                                    <TableCell className="px-4 text-right text-emerald-700 tabular-nums dark:text-emerald-400">
                                        {movement.quantity > 0 &&
                                            movement.quantity}
                                    </TableCell>
                                    <TableCell className="px-4 text-right text-destructive tabular-nums">
                                        {movement.quantity < 0 &&
                                            -movement.quantity}
                                    </TableCell>
                                    <TableCell className="px-4 text-right font-medium tabular-nums">
                                        {movement.balance}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                {movements.meta.last_page > 1 && (
                    <DataPagination
                        meta={movements.meta}
                        pageUrl={pageUrl}
                        onPageChange={goToPage}
                        disabled={isLoading}
                    />
                )}
            </div>

            {movementType && (
                <MovementDialog
                    kit={kit}
                    type={movementType}
                    onClose={() => setMovementType(null)}
                />
            )}
        </>
    );
}
