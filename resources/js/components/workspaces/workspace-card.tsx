import { Briefcase, Pencil, Plus, Trash2, Users } from 'lucide-react';
import { useState } from 'react';
import PositionController from '@/actions/App/Http/Controllers/PositionController';
import WorkspaceController from '@/actions/App/Http/Controllers/WorkspaceController';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import NameFormDialog from '@/components/workspaces/name-form-dialog';
import { useCan } from '@/hooks/use-can';
import type { Company, Position, Workspace } from '@/types';

type WorkspaceCardProps = {
    company: Company;
    workspace: Workspace;
    /** Employees of the whole company, to show the share of the workspace. */
    companyEmployeesCount: number;
};

/**
 * Icon button that deletes a record. When the record is still in use it is
 * disabled and a tooltip explains why.
 */
function DeleteButton({
    label,
    disabledReason,
    onClick,
}: {
    label: string;
    disabledReason?: string;
    onClick: () => void;
}) {
    const button = (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className="size-7 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
            aria-label={label}
            disabled={!!disabledReason}
            onClick={onClick}
        >
            <Trash2 className="size-3.5" />
        </Button>
    );

    if (!disabledReason) {
        return button;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span tabIndex={0}>{button}</span>
            </TooltipTrigger>
            <TooltipContent>{disabledReason}</TooltipContent>
        </Tooltip>
    );
}

/**
 * Icon button that opens the dialog to rename a record.
 */
function EditButton({
    label,
    onClick,
}: {
    label: string;
    onClick: () => void;
}) {
    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className="size-7 text-muted-foreground hover:text-foreground"
            aria-label={label}
            onClick={onClick}
        >
            <Pencil className="size-3.5" />
        </Button>
    );
}

function percentOf(part: number, total: number): number {
    return total > 0 ? Math.round((part / total) * 100) : 0;
}

/**
 * A workspace with its positions and how many employees each one has.
 */
export default function WorkspaceCard({
    company,
    workspace,
    companyEmployeesCount,
}: WorkspaceCardProps) {
    const can = useCan();
    const [isPositionDialogOpen, setIsPositionDialogOpen] = useState(false);
    const [isDeleteWorkspaceOpen, setIsDeleteWorkspaceOpen] = useState(false);
    const [isEditWorkspaceOpen, setIsEditWorkspaceOpen] = useState(false);
    const [positionToEdit, setPositionToEdit] = useState<Position | null>(null);
    const [positionToDelete, setPositionToDelete] = useState<Position | null>(
        null,
    );
    const positions = workspace.positions ?? [];
    const workspaceEmployees = workspace.employees_count ?? 0;
    const employeesWithPosition = positions.reduce(
        (total, position) => total + (position.employees_count ?? 0),
        0,
    );
    const employeesWithoutPosition = Math.max(
        workspaceEmployees - employeesWithPosition,
        0,
    );

    const rows = [
        ...positions.map((position) => ({
            key: `position-${position.id}`,
            position,
            name: position.name,
            employees: position.employees_count ?? 0,
            isUnassigned: false,
        })),
        ...(employeesWithoutPosition > 0
            ? [
                  {
                      key: 'without-position',
                      position: null,
                      name: 'Sin cargo asignado',
                      employees: employeesWithoutPosition,
                      isUnassigned: true,
                  },
              ]
            : []),
    ];

    return (
        <Card className="gap-4">
            <CardHeader className="flex flex-row items-start justify-between gap-4">
                <div className="flex flex-col gap-1.5">
                    <CardTitle>{workspace.name}</CardTitle>
                    <CardDescription>
                        {percentOf(workspaceEmployees, companyEmployeesCount)}%
                        del personal de la empresa
                    </CardDescription>
                </div>
                <div className="flex shrink-0 items-center gap-1.5">
                    <Badge variant="outline">
                        <Briefcase />
                        {workspace.positions_count ?? positions.length}{' '}
                        {(workspace.positions_count ?? positions.length) === 1
                            ? 'cargo'
                            : 'cargos'}
                    </Badge>
                    <Badge variant="secondary">
                        <Users />
                        {workspaceEmployees}
                    </Badge>
                    {can('update.workspaces') && (
                        <EditButton
                            label={`Editar el área ${workspace.name}`}
                            onClick={() => setIsEditWorkspaceOpen(true)}
                        />
                    )}
                    {can('destroy.workspaces') && (
                        <DeleteButton
                            label={`Eliminar el área ${workspace.name}`}
                            disabledReason={
                                workspaceEmployees > 0
                                    ? 'No se puede eliminar un área con empleados'
                                    : undefined
                            }
                            onClick={() => setIsDeleteWorkspaceOpen(true)}
                        />
                    )}
                </div>
            </CardHeader>
            <CardContent>
                {rows.length === 0 ? (
                    <Empty className="border p-6 md:p-6">
                        <EmptyDescription>
                            El área no tiene cargos registrados.
                        </EmptyDescription>
                    </Empty>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {rows.map((row) => {
                            const share = percentOf(
                                row.employees,
                                workspaceEmployees,
                            );

                            return (
                                <li
                                    key={row.key}
                                    className="flex flex-col gap-1.5"
                                >
                                    <div className="flex items-baseline justify-between gap-3 text-sm">
                                        <span
                                            className={
                                                row.isUnassigned
                                                    ? 'text-muted-foreground italic'
                                                    : 'font-medium'
                                            }
                                        >
                                            {row.name}
                                        </span>
                                        <span className="flex shrink-0 items-center gap-1 tabular-nums">
                                            {row.employees}
                                            <span className="ml-0.5 text-xs text-muted-foreground">
                                                {share}%
                                            </span>
                                            {row.position &&
                                                can('update.positions') && (
                                                    <EditButton
                                                        label={`Editar el cargo ${row.name}`}
                                                        onClick={() =>
                                                            setPositionToEdit(
                                                                row.position,
                                                            )
                                                        }
                                                    />
                                                )}
                                            {row.position &&
                                                can('destroy.positions') && (
                                                    <DeleteButton
                                                        label={`Eliminar el cargo ${row.name}`}
                                                        disabledReason={
                                                            row.employees > 0
                                                                ? 'No se puede eliminar un cargo con empleados'
                                                                : undefined
                                                        }
                                                        onClick={() =>
                                                            setPositionToDelete(
                                                                row.position,
                                                            )
                                                        }
                                                    />
                                                )}
                                        </span>
                                    </div>
                                    <div
                                        className="h-1.5 overflow-hidden rounded-full bg-muted"
                                        role="meter"
                                        aria-label={`Empleados en ${row.name}`}
                                        aria-valuemin={0}
                                        aria-valuemax={workspaceEmployees}
                                        aria-valuenow={row.employees}
                                    >
                                        <div
                                            className={
                                                row.isUnassigned
                                                    ? 'h-full rounded-full bg-muted-foreground/40'
                                                    : 'h-full rounded-full bg-(--chart-1)'
                                            }
                                            style={{ width: `${share}%` }}
                                        />
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}

                {can('store.positions') && (
                    <NameFormDialog
                        form={PositionController.store.form({ workspace })}
                        open={isPositionDialogOpen}
                        onOpenChange={setIsPositionDialogOpen}
                        title="Nuevo cargo"
                        description={`Agrega un cargo al área ${workspace.name}.`}
                        label="Nombre del cargo"
                        placeholder="Operario de producción"
                        trigger={
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="mt-4 w-full border-dashed"
                            >
                                <Plus />
                                Nuevo cargo
                            </Button>
                        }
                    />
                )}
            </CardContent>

            <NameFormDialog
                form={WorkspaceController.update.form({ workspace })}
                open={isEditWorkspaceOpen}
                onOpenChange={setIsEditWorkspaceOpen}
                title="Editar área de trabajo"
                description={`Cambia el nombre del área ${workspace.name}.`}
                label="Nombre del área"
                defaultName={workspace.name}
            />

            {positionToEdit && (
                <NameFormDialog
                    form={PositionController.update.form({
                        workspace,
                        position: positionToEdit.id,
                    })}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setPositionToEdit(null);
                        }
                    }}
                    title="Editar cargo"
                    description={`Cambia el nombre del cargo ${positionToEdit.name}.`}
                    label="Nombre del cargo"
                    defaultName={positionToEdit.name}
                />
            )}

            <ConfirmDeleteDialog
                form={WorkspaceController.destroy.form({ workspace })}
                open={isDeleteWorkspaceOpen}
                onOpenChange={setIsDeleteWorkspaceOpen}
                title="Eliminar área de trabajo"
                description={`Se eliminará el área ${workspace.name} junto con sus cargos. Esta acción no se puede deshacer.`}
            />

            {positionToDelete && (
                <ConfirmDeleteDialog
                    form={PositionController.destroy.form({
                        workspace,
                        position: positionToDelete.id,
                    })}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setPositionToDelete(null);
                        }
                    }}
                    title="Eliminar cargo"
                    description={`Se eliminará el cargo ${positionToDelete.name} del área ${workspace.name}. Esta acción no se puede deshacer.`}
                />
            )}
        </Card>
    );
}
