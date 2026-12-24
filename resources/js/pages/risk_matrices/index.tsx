import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import MatrixFormDialog from '@/components/risk-matrices/matrix-form-dialog';
import RiskLevelBadge from '@/components/risk-matrices/risk-level-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import { formatDate } from '@/components/vulnerability-groups/date-range';
import riskMatrices from '@/routes/risk-matrices';
import type { HazardRiskLevelOption, RiskMatrix } from '@/types';

type IndexProps = {
    matrices: RiskMatrix[];
    levels: HazardRiskLevelOption[];
};

/**
 * Versions of the risk matrix of the company, the latest first, with their
 * hazards by risk level.
 */
export default function Index({ matrices, levels }: IndexProps) {
    const can = useCan();
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Matriz de riesgos', href: riskMatrices.index() },
        ],
    });

    return (
        <>
            <Head title="Matriz de riesgos" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Matriz de riesgos"
                        description="Identificación de peligros y evaluación de riesgos (método general del INSHT). Cada evaluación es una versión."
                    />
                    {can('store.risk-matrices') && (
                        <MatrixFormDialog
                            open={isCreateDialogOpen}
                            onOpenChange={setIsCreateDialogOpen}
                            canCopyHazards={matrices.length > 0}
                            trigger={
                                <Button>
                                    <Plus />
                                    Nueva versión
                                </Button>
                            }
                        />
                    )}
                </div>

                {matrices.length === 0 ? (
                    <Empty className="border p-6 md:p-6">
                        <EmptyDescription>
                            La empresa todavía no tiene una matriz de riesgos.
                        </EmptyDescription>
                    </Empty>
                ) : (
                    <div className="rounded-xl border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="px-4">
                                        Versión
                                    </TableHead>
                                    <TableHead className="px-4">
                                        Evaluada el
                                    </TableHead>
                                    <TableHead className="px-4">
                                        Revisión
                                    </TableHead>
                                    <TableHead className="px-4 text-right">
                                        Peligros
                                    </TableHead>
                                    <TableHead className="px-4">
                                        Por nivel de riesgo
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {matrices.map((matrix) => (
                                    <TableRow key={matrix.id}>
                                        <TableCell className="px-4 font-medium">
                                            <Link
                                                href={riskMatrices.show(
                                                    matrix.id,
                                                )}
                                                className="hover:underline"
                                            >
                                                Versión {matrix.version}
                                            </Link>
                                            {matrix.is_latest && (
                                                <Badge
                                                    variant="secondary"
                                                    className="ml-2"
                                                >
                                                    Vigente
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="px-4">
                                            {formatDate(matrix.evaluated_on)}
                                        </TableCell>
                                        <TableCell className="px-4">
                                            {matrix.review_on
                                                ? formatDate(matrix.review_on)
                                                : '—'}
                                        </TableCell>
                                        <TableCell className="px-4 text-right tabular-nums">
                                            {matrix.hazards_count}
                                        </TableCell>
                                        <TableCell className="px-4">
                                            <div className="flex flex-wrap gap-1">
                                                {levels
                                                    .filter(
                                                        (level) =>
                                                            (matrix.levels?.[
                                                                level.value
                                                            ] ?? 0) > 0,
                                                    )
                                                    .reverse()
                                                    .map((level) => (
                                                        <RiskLevelBadge
                                                            key={level.value}
                                                            level={level.value}
                                                            label={`${level.label}: ${matrix.levels?.[level.value]}`}
                                                        />
                                                    ))}
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}
            </div>
        </>
    );
}
