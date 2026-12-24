import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    ClipboardCheck,
    PackagePlus,
    Pencil,
    Plus,
    Search,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import DataPagination from '@/components/data-pagination';
import DispensaryTabs from '@/components/dispensary/dispensary-tabs';
import Heading from '@/components/heading';
import MedicalKitFormDialog from '@/components/medical-kits/medical-kit-form-dialog';
import MovementDialog from '@/components/medical-kits/movement-dialog';
import StockBadge from '@/components/medical-kits/stock-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
    MedicalKitFilters,
    MedicalKitMovementType,
    Paginated,
} from '@/types';

type IndexProps = {
    filters: MedicalKitFilters;
    /** Medications to restock in the whole company, whatever the filters. */
    lowStockCount: number;
    kits: Paginated<MedicalKit>;
};

const typingDelay = 400;

/**
 * Medications of the current company with their stock. The name leads to
 * the kardex.
 */
export default function Index({ filters, lowStockCount, kits }: IndexProps) {
    const can = useCan();
    const { goToPage, pageUrl, isLoading } = usePaginatedProp('kits', 'page');
    const [search, setSearch] = useState(filters.search ?? '');
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editing, setEditing] = useState<MedicalKit | null>(null);
    const [moving, setMoving] = useState<{
        kit: MedicalKit;
        type: MedicalKitMovementType;
    } | null>(null);
    const canUpdate = can('update.medical-kits');
    const hasFilters = filters.search !== null || filters.low_stock;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Dispensario', href: medicalKitsIndex() },
            { title: 'Botiquín', href: medicalKitsIndex() },
        ],
    });

    const applyFilters = (next: MedicalKitFilters) =>
        router.get(
            medicalKitsIndex().url,
            {
                ...(next.search ? { search: next.search } : {}),
                ...(next.low_stock ? { low_stock: 1 } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useEffect(() => {
        const typedSearch = search.trim() || null;

        if (typedSearch === filters.search) {
            return;
        }

        const timeout = setTimeout(
            () => applyFilters({ ...filters, search: typedSearch }),
            typingDelay,
        );

        return () => clearTimeout(timeout);
    }, [search]);

    const openForm = (kit: MedicalKit | null) => {
        setEditing(kit);
        setIsFormOpen(true);
    };

    return (
        <>
            <Head title="Botiquín" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Dispensario"
                        description="Medicamentos de la empresa, su stock y su kardex."
                    />
                    {can('store.medical-kits') && (
                        <Button onClick={() => openForm(null)}>
                            <Plus />
                            Nuevo medicamento
                        </Button>
                    )}
                </div>

                <DispensaryTabs />

                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Medicamento o presentación"
                            aria-label="Buscar por medicamento o presentación"
                            className="pl-8"
                        />
                    </div>
                    <Button
                        variant={filters.low_stock ? 'default' : 'outline'}
                        aria-pressed={filters.low_stock}
                        onClick={() =>
                            applyFilters({
                                search: search.trim() || null,
                                low_stock: !filters.low_stock,
                            })
                        }
                    >
                        Por reponer ({lowStockCount})
                    </Button>
                </div>

                <div className="rounded-xl border" aria-busy={isLoading}>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-4">
                                    Medicamento
                                </TableHead>
                                <TableHead className="px-4">Unidad</TableHead>
                                <TableHead className="px-4 text-right">
                                    Stock
                                </TableHead>
                                <TableHead className="px-4 text-right">
                                    Mínimo
                                </TableHead>
                                <TableHead className="px-4">Estado</TableHead>
                                {canUpdate && (
                                    <TableHead className="px-4">
                                        <span className="sr-only">
                                            Acciones
                                        </span>
                                    </TableHead>
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {kits.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={canUpdate ? 6 : 5}
                                        className="h-24 text-center text-muted-foreground"
                                    >
                                        {hasFilters
                                            ? 'Ningún medicamento coincide con los filtros.'
                                            : 'No hay medicamentos registrados.'}
                                    </TableCell>
                                </TableRow>
                            )}
                            {kits.data.map((kit) => (
                                <TableRow key={kit.id}>
                                    <TableCell className="px-4">
                                        <Link
                                            href={show(kit.id)}
                                            className="font-medium hover:underline"
                                        >
                                            {kit.medication}
                                        </Link>
                                        <span className="block text-xs text-muted-foreground">
                                            {kit.presentation}
                                        </span>
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {kit.unit}
                                    </TableCell>
                                    <TableCell className="px-4 text-right font-medium tabular-nums">
                                        {kit.stock}
                                    </TableCell>
                                    <TableCell className="px-4 text-right text-muted-foreground tabular-nums">
                                        {kit.min_stock}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        <StockBadge kit={kit} />
                                    </TableCell>
                                    {canUpdate && (
                                        <TableCell className="px-4 text-right">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setMoving({
                                                        kit,
                                                        type: 'income',
                                                    })
                                                }
                                            >
                                                <PackagePlus />
                                                Ingreso
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setMoving({
                                                        kit,
                                                        type: 'adjustment',
                                                    })
                                                }
                                            >
                                                <ClipboardCheck />
                                                Ajustar
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Editar ${kit.medication} ${kit.presentation}`}
                                                onClick={() => openForm(kit)}
                                            >
                                                <Pencil />
                                            </Button>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                {kits.meta.last_page > 1 && (
                    <DataPagination
                        meta={kits.meta}
                        pageUrl={pageUrl}
                        onPageChange={goToPage}
                        disabled={isLoading}
                    />
                )}
            </div>

            <MedicalKitFormDialog
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                kit={editing}
            />
            {moving && (
                <MovementDialog
                    kit={moving.kit}
                    type={moving.type}
                    onClose={() => setMoving(null)}
                />
            )}
        </>
    );
}
