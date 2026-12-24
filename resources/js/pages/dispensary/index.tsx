import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    Eye,
    LayoutDashboard,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import DispensaryCareController from '@/actions/App/Http/Controllers/DispensaryCareController';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import DataPagination from '@/components/data-pagination';
import CareDetailDialog from '@/components/dispensary/care-detail-dialog';
import CareFormDialog from '@/components/dispensary/care-form-dialog';
import DispensaryTabs from '@/components/dispensary/dispensary-tabs';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate } from '@/components/vulnerability-groups/date-range';
import { useCan } from '@/hooks/use-can';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import {
    dashboard as dispensaryDashboard,
    index as dispensaryIndex,
} from '@/routes/dispensary';
import type {
    DispensaryCare,
    DispensaryCareDisposition,
    DispensaryCareFilters,
    DispensaryCareType,
    DispensaryOption,
    MedicalKit,
    Paginated,
} from '@/types';

type IndexProps = {
    filters: DispensaryCareFilters;
    types: DispensaryOption<DispensaryCareType>[];
    dispositions: DispensaryOption<DispensaryCareDisposition>[];
    kits: MedicalKit[];
    cares: Paginated<DispensaryCare>;
};

/** Value of the "all" option: Radix Select items can not use ''. */
const allOption = 'all';

const typingDelay = 400;

const emptyFilters: DispensaryCareFilters = {
    search: null,
    type: null,
    from: null,
    to: null,
};

/**
 * Cares given in the dispensary of the company, the latest first.
 */
export default function Index({
    filters,
    types,
    dispositions,
    kits,
    cares,
}: IndexProps) {
    const can = useCan();
    const { goToPage, pageUrl, isLoading } = usePaginatedProp('cares', 'page');
    const [search, setSearch] = useState(filters.search ?? '');
    const [isCreating, setIsCreating] = useState(false);
    const [viewing, setViewing] = useState<DispensaryCare | null>(null);
    const [editing, setEditing] = useState<DispensaryCare | null>(null);
    const [deleting, setDeleting] = useState<DispensaryCare | null>(null);
    const hasFilters = Object.values(filters).some((value) => value !== null);

    setLayoutProps({
        breadcrumbs: [{ title: 'Dispensario', href: dispensaryIndex() }],
    });

    const applyFilters = (next: DispensaryCareFilters) =>
        router.get(
            dispensaryIndex().url,
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== null),
            ),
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

    return (
        <>
            <Head title="Dispensario" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Dispensario"
                        description="Atenciones médicas de los empleados de la empresa."
                    />
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={dispensaryDashboard()}>
                                <LayoutDashboard />
                                Dashboard
                            </Link>
                        </Button>
                        {can('store.dispensary-cares') && (
                            <Button onClick={() => setIsCreating(true)}>
                                <Plus />
                                Registrar atención
                            </Button>
                        )}
                    </div>
                </div>

                <DispensaryTabs />

                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Empleado o cédula"
                            aria-label="Buscar por empleado o cédula"
                            className="pl-8"
                        />
                    </div>
                    <Select
                        value={filters.type ?? allOption}
                        onValueChange={(value) =>
                            applyFilters({
                                ...filters,
                                type:
                                    value === allOption
                                        ? null
                                        : (value as DispensaryCareType),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-64"
                            aria-label="Filtrar por tipo de atención"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={allOption}>
                                Todos los tipos
                            </SelectItem>
                            {types.map((type) => (
                                <SelectItem key={type.value} value={type.value}>
                                    {type.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Input
                        type="date"
                        className="w-40"
                        aria-label="Atenciones desde"
                        value={filters.from ?? ''}
                        max={filters.to ?? undefined}
                        onChange={(event) =>
                            applyFilters({
                                ...filters,
                                from: event.target.value || null,
                            })
                        }
                    />
                    <span className="text-sm text-muted-foreground" aria-hidden>
                        a
                    </span>
                    <Input
                        type="date"
                        className="w-40"
                        aria-label="Atenciones hasta"
                        value={filters.to ?? ''}
                        min={filters.from ?? undefined}
                        onChange={(event) =>
                            applyFilters({
                                ...filters,
                                to: event.target.value || null,
                            })
                        }
                    />
                    {hasFilters && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                setSearch('');
                                applyFilters(emptyFilters);
                            }}
                        >
                            <X />
                            Limpiar
                        </Button>
                    )}
                </div>

                <p className="text-sm text-muted-foreground">
                    {cares.meta.total === 1
                        ? '1 atención'
                        : `${cares.meta.total} atenciones`}
                </p>

                <div className="rounded-xl border" aria-busy={isLoading}>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-4">Fecha</TableHead>
                                <TableHead className="px-4">Empleado</TableHead>
                                <TableHead className="px-4">
                                    Tipo y motivo
                                </TableHead>
                                <TableHead className="px-4">
                                    Diagnóstico
                                </TableHead>
                                <TableHead className="px-4">
                                    Disposición
                                </TableHead>
                                <TableHead className="px-4">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {cares.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="h-24 text-center text-muted-foreground"
                                    >
                                        {hasFilters
                                            ? 'Ninguna atención coincide con los filtros.'
                                            : 'No hay atenciones registradas.'}
                                    </TableCell>
                                </TableRow>
                            )}
                            {cares.data.map((care) => (
                                <TableRow key={care.id} className="align-top">
                                    <TableCell className="px-4 tabular-nums">
                                        {formatDate(care.date)}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        <span className="font-medium">
                                            {care.employee.full_name}
                                        </span>
                                        <span className="block text-xs text-muted-foreground tabular-nums">
                                            {care.employee.id_card} ·{' '}
                                            {care.employee.workspace?.name ??
                                                'Sin área'}
                                        </span>
                                    </TableCell>
                                    <TableCell className="max-w-72 px-4 whitespace-normal">
                                        {care.type_label}
                                        <span className="line-clamp-2 text-xs text-muted-foreground">
                                            {care.reason}
                                        </span>
                                    </TableCell>
                                    <TableCell className="max-w-64 px-4 whitespace-normal">
                                        <span className="font-mono text-xs font-semibold">
                                            {care.diagnosis.code}
                                        </span>
                                        <span className="line-clamp-2 text-xs text-muted-foreground">
                                            {care.diagnosis.description}
                                        </span>
                                    </TableCell>
                                    <TableCell className="max-w-52 px-4 whitespace-normal">
                                        {care.disposition_label}
                                        {care.next_date && (
                                            <span className="block text-xs text-muted-foreground">
                                                Control:{' '}
                                                {formatDate(care.next_date)}
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell className="px-4 text-right">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Ver atención"
                                            onClick={() => setViewing(care)}
                                        >
                                            <Eye />
                                        </Button>
                                        {can('update.dispensary-cares') && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Editar atención"
                                                onClick={() => setEditing(care)}
                                            >
                                                <Pencil />
                                            </Button>
                                        )}
                                        {can('destroy.dispensary-cares') && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Eliminar atención"
                                                className="text-destructive"
                                                onClick={() =>
                                                    setDeleting(care)
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                {cares.meta.last_page > 1 && (
                    <DataPagination
                        meta={cares.meta}
                        pageUrl={pageUrl}
                        onPageChange={goToPage}
                        disabled={isLoading}
                    />
                )}
            </div>

            {(isCreating || editing) && (
                <CareFormDialog
                    key={editing?.id ?? 'new'}
                    care={editing}
                    types={types}
                    dispositions={dispositions}
                    kits={kits}
                    onClose={() => {
                        setIsCreating(false);
                        setEditing(null);
                    }}
                />
            )}
            {viewing && (
                <CareDetailDialog
                    care={viewing}
                    onClose={() => setViewing(null)}
                />
            )}
            {deleting && (
                <ConfirmDeleteDialog
                    form={DispensaryCareController.destroy.form(deleting.id)}
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    title="Eliminar atención"
                    description={`¿Eliminar la atención del ${formatDate(deleting.date)} de ${deleting.employee.full_name}? También se eliminan sus signos vitales${deleting.medications.length > 0 ? ' y los medicamentos entregados vuelven al botiquín' : ''}.`}
                />
            )}
        </>
    );
}
