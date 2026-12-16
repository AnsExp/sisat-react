import { Head, setLayoutProps } from '@inertiajs/react';
import { Lock, Pencil, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import RiskMatrixController from '@/actions/App/Http/Controllers/RiskMatrixController';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import Heading from '@/components/heading';
import HazardFormDialog from '@/components/risk-matrices/hazard-form-dialog';
import MatrixFormDialog from '@/components/risk-matrices/matrix-form-dialog';
import RiskHeatMap from '@/components/risk-matrices/risk-heat-map';
import type { HeatMapCell } from '@/components/risk-matrices/risk-heat-map';
import RiskLevelBadge from '@/components/risk-matrices/risk-level-badge';
import { formatDate } from '@/components/vulnerability-groups/date-range';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { useCan } from '@/hooks/use-can';
import riskMatrices from '@/routes/risk-matrices';
import type {
    Hazard,
    RiskMatrix,
    RiskMatrixOptions,
    RiskMatrixWorkspace,
} from '@/types';

type ShowProps = {
    matrix: RiskMatrix & { hazards: Hazard[] };
    workspaces: RiskMatrixWorkspace[];
    options: RiskMatrixOptions;
};

/**
 * A version of the risk matrix: its hazards by level, the heat map that
 * filters them and the table. Only the latest version can be changed.
 */
export default function Show({ matrix, workspaces, options }: ShowProps) {
    const can = useCan();
    const canEdit = matrix.is_latest && can('update.risk-matrices');
    const [cell, setCell] = useState<HeatMapCell | null>(null);
    const [isMatrixDialogOpen, setIsMatrixDialogOpen] = useState(false);
    const [isHazardDialogOpen, setIsHazardDialogOpen] = useState(false);
    const [editing, setEditing] = useState<Hazard | null>(null);
    const [deleting, setDeleting] = useState<Hazard | null>(null);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Matriz de riesgos', href: riskMatrices.index() },
            {
                title: `Versión ${matrix.version}`,
                href: riskMatrices.show(matrix.id),
            },
        ],
    });

    const hazards = cell
        ? matrix.hazards.filter(
              (hazard) =>
                  hazard.probability === cell.probability &&
                  hazard.consequence === cell.consequence,
          )
        : matrix.hazards;

    const openHazardDialog = (hazard: Hazard | null) => {
        setEditing(hazard);
        setIsHazardDialogOpen(true);
    };

    return (
        <>
            <Head title={`Matriz de riesgos ${matrix.version}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title={`Matriz de riesgos · versión ${matrix.version}`}
                        description={[
                            `Evaluada el ${formatDate(matrix.evaluated_on)}`,
                            matrix.review_on &&
                                `revisión el ${formatDate(matrix.review_on)}`,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    />
                    {canEdit && (
                        <div className="flex gap-2">
                            <MatrixFormDialog
                                matrix={matrix}
                                open={isMatrixDialogOpen}
                                onOpenChange={setIsMatrixDialogOpen}
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Datos de la matriz
                                    </Button>
                                }
                            />
                            <Button onClick={() => openHazardDialog(null)}>
                                <Plus />
                                Registrar peligro
                            </Button>
                        </div>
                    )}
                </div>

                {!matrix.is_latest && (
                    <Alert>
                        <Lock />
                        <AlertTitle>Versión anterior</AlertTitle>
                        <AlertDescription>
                            Se conserva como registro de la evaluación; solo la
                            versión vigente se puede modificar.
                        </AlertDescription>
                    </Alert>
                )}

                {matrix.notes && (
                    <p className="text-sm whitespace-pre-line text-muted-foreground">
                        {matrix.notes}
                    </p>
                )}

                <div className="grid gap-4 lg:grid-cols-[minmax(0,26rem)_1fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Mapa de calor</CardTitle>
                            <CardDescription>
                                Probabilidad × consecuencia. Toca una celda para
                                ver sus peligros.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <RiskHeatMap
                                hazards={matrix.hazards}
                                options={options}
                                selected={cell}
                                onSelect={setCell}
                            />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Peligros por nivel de riesgo</CardTitle>
                            <CardDescription>
                                {matrix.hazards.length === 1
                                    ? '1 peligro identificado'
                                    : `${matrix.hazards.length} peligros identificados`}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ul className="grid gap-3">
                                {[...options.levels].reverse().map((level) => (
                                    <li
                                        key={level.value}
                                        className="grid grid-cols-[7rem_2.5rem_1fr] items-start gap-2 text-sm"
                                    >
                                        <RiskLevelBadge
                                            level={level.value}
                                            label={level.label}
                                        />
                                        <span className="text-right font-semibold tabular-nums">
                                            {
                                                matrix.hazards.filter(
                                                    (hazard) =>
                                                        hazard.risk_level ===
                                                        level.value,
                                                ).length
                                            }
                                        </span>
                                        <span className="text-muted-foreground">
                                            {level.action}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                </div>

                <div className="flex items-center justify-between gap-2">
                    <p className="text-sm text-muted-foreground">
                        {cell
                            ? `${hazards.length} de ${matrix.hazards.length} peligros en la celda elegida`
                            : 'Peligros, el riesgo más alto primero'}
                    </p>
                    {cell && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setCell(null)}
                        >
                            <X />
                            Ver todos
                        </Button>
                    )}
                </div>

                <div className="rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-4">Nivel</TableHead>
                                <TableHead className="px-4">Peligro</TableHead>
                                <TableHead className="px-4">
                                    Área y puesto
                                </TableHead>
                                <TableHead className="px-4 text-right">
                                    Expuestos
                                </TableHead>
                                <TableHead className="px-4">Controles</TableHead>
                                <TableHead className="px-4">
                                    Seguimiento
                                </TableHead>
                                {canEdit && (
                                    <TableHead className="px-4">
                                        <span className="sr-only">
                                            Acciones
                                        </span>
                                    </TableHead>
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {hazards.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={canEdit ? 7 : 6}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        {cell
                                            ? 'Ningún peligro en esta celda.'
                                            : 'No hay peligros registrados en esta versión.'}
                                    </TableCell>
                                </TableRow>
                            )}
                            {hazards.map((hazard) => (
                                <TableRow
                                    key={hazard.id}
                                    className="align-top"
                                >
                                    <TableCell className="px-4">
                                        <RiskLevelBadge
                                            level={hazard.risk_level}
                                            label={hazard.risk_level_label}
                                        />
                                    </TableCell>
                                    <TableCell className="max-w-72 px-4 whitespace-normal">
                                        <div className="font-medium">
                                            {hazard.risk_factor}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {hazard.hazard_type_label}
                                            {hazard.process &&
                                                ` · ${hazard.process}`}
                                        </div>
                                        <div className="mt-1 text-sm">
                                            {hazard.description}
                                        </div>
                                    </TableCell>
                                    <TableCell className="px-4 whitespace-normal">
                                        <div>
                                            {hazard.workspace_name ??
                                                'Toda la empresa'}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {hazard.position_name ??
                                                'Todos los puestos'}
                                        </div>
                                    </TableCell>
                                    <TableCell className="px-4 text-right tabular-nums">
                                        {hazard.exposed_workers}
                                    </TableCell>
                                    <TableCell className="max-w-72 px-4 whitespace-normal">
                                        {hazard.controls.length === 0 ? (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        ) : (
                                            <ul className="grid gap-1 text-sm">
                                                {hazard.controls.map(
                                                    (control, index) => (
                                                        <li key={index}>
                                                            <span className="text-xs text-muted-foreground">
                                                                {
                                                                    control.type_label
                                                                }
                                                                :
                                                            </span>{' '}
                                                            {
                                                                control.description
                                                            }
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        )}
                                    </TableCell>
                                    <TableCell className="px-4 whitespace-normal">
                                        <Badge variant="outline">
                                            {hazard.status_label}
                                        </Badge>
                                        {(hazard.responsible ||
                                            hazard.target_date) && (
                                            <div className="mt-1 text-xs text-muted-foreground">
                                                {[
                                                    hazard.responsible,
                                                    hazard.target_date &&
                                                        formatDate(
                                                            hazard.target_date,
                                                        ),
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </div>
                                        )}
                                    </TableCell>
                                    {canEdit && (
                                        <TableCell className="px-4">
                                            <div className="flex justify-end gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Editar ${hazard.risk_factor}`}
                                                    onClick={() =>
                                                        openHazardDialog(hazard)
                                                    }
                                                >
                                                    <Pencil />
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Eliminar ${hazard.risk_factor}`}
                                                    onClick={() =>
                                                        setDeleting(hazard)
                                                    }
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </div>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>

            {canEdit && (
                <>
                    <HazardFormDialog
                        matrix={matrix}
                        hazard={editing}
                        open={isHazardDialogOpen}
                        onOpenChange={setIsHazardDialogOpen}
                        workspaces={workspaces}
                        options={options}
                    />
                    <ConfirmDeleteDialog
                        form={RiskMatrixController.destroyHazard.form({
                            riskMatrix: matrix.id,
                            hazard: deleting?.id ?? 0,
                        })}
                        open={deleting !== null}
                        onOpenChange={(open) => !open && setDeleting(null)}
                        title="Eliminar peligro"
                        description={`Se eliminará el peligro «${deleting?.risk_factor ?? ''}» de la versión ${matrix.version}. Esta acción no se puede deshacer.`}
                    />
                </>
            )}
        </>
    );
}
