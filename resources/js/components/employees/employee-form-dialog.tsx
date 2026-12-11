import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import EmployeeController from '@/actions/App/Http/Controllers/EmployeeController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import type { Employee, Gender, Position, Workspace } from '@/types';

type EmployeeFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Workspaces of the company, each with its positions loaded. */
    workspaces: Workspace[];
    /** Employee to edit. Without it the dialog creates a new one. */
    employee?: Employee;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
    title?: string;
    description?: string;
};

const genderOptions: { value: Gender; label: string }[] = [
    { value: 'male', label: 'Masculino' },
    { value: 'female', label: 'Femenino' },
    { value: 'other', label: 'Otro' },
];

/**
 * Dialog with the employee form. It stores a new employee, or updates the
 * given one, and closes itself once the server accepts the data.
 */
export default function EmployeeFormDialog({
    open,
    onOpenChange,
    workspaces,
    employee,
    trigger,
    title = 'Nuevo empleado',
    description = 'Registra los datos del empleado.',
}: EmployeeFormDialogProps) {
    const initialWorkspaceId = employee ? String(employee.workspace_id) : '';
    const initialPositionId = employee ? String(employee.position_id) : '';
    const [workspaceId, setWorkspaceId] = useState(initialWorkspaceId);
    const [positionId, setPositionId] = useState(initialPositionId);

    const positions: Position[] =
        workspaces.find((workspace) => String(workspace.id) === workspaceId)
            ?.positions ?? [];

    const handleWorkspaceChange = (selectedWorkspaceId: string) => {
        setWorkspaceId(selectedWorkspaceId);
        setPositionId('');
    };

    const resetWorkspaceAndPosition = () => {
        setWorkspaceId(initialWorkspaceId);
        setPositionId(initialPositionId);
    };

    const handleOpenChange = (isOpen: boolean) => {
        if (isOpen) {
            resetWorkspaceAndPosition();
        }

        onOpenChange(isOpen);
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <Form
                    {...(employee ? EmployeeController.update.form(employee) : EmployeeController.store.form())}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => {
                        resetWorkspaceAndPosition();
                        handleOpenChange(false);
                    }}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field>
                                    <FieldLabel htmlFor="employee-first-name">
                                        Primer nombre
                                    </FieldLabel>
                                    <Input
                                        id="employee-first-name"
                                        name="first_name"
                                        required
                                        defaultValue={employee?.first_name}
                                        autoFocus
                                        aria-invalid={
                                            !!errors.first_name || undefined
                                        }
                                    />
                                    <InputError message={errors.first_name} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-second-first-name">
                                        Segundo nombre
                                    </FieldLabel>
                                    <Input
                                        id="employee-second-first-name"
                                        name="second_first_name"
                                        defaultValue={employee?.second_first_name ?? ''}
                                        aria-invalid={
                                            !!errors.second_first_name ||
                                            undefined
                                        }
                                    />
                                    <InputError
                                        message={errors.second_first_name}
                                    />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-last-name">
                                        Primer apellido
                                    </FieldLabel>
                                    <Input
                                        id="employee-last-name"
                                        name="last_name"
                                        required
                                        defaultValue={employee?.last_name}
                                        aria-invalid={
                                            !!errors.last_name || undefined
                                        }
                                    />
                                    <InputError message={errors.last_name} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-second-last-name">
                                        Segundo apellido
                                    </FieldLabel>
                                    <Input
                                        id="employee-second-last-name"
                                        defaultValue={employee?.second_last_name ?? ''}
                                        name="second_last_name"
                                        aria-invalid={
                                            !!errors.second_last_name ||
                                            undefined
                                        }
                                    />
                                    <InputError
                                        message={errors.second_last_name}
                                    />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-id-card">
                                        Cédula
                                    </FieldLabel>
                                    <Input
                                        id="employee-id-card"
                                        name="id_card"
                                        required
                                        inputMode="numeric"
                                        defaultValue={employee?.id_card}
                                        maxLength={20}
                                        aria-invalid={
                                            !!errors.id_card || undefined
                                        }
                                    />
                                    <InputError message={errors.id_card} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-birthday">
                                        Fecha de nacimiento
                                    </FieldLabel>
                                    <Input
                                        id="employee-birthday"
                                        name="birthday"
                                        type="date"
                                        required
                                        defaultValue={employee?.birthday ?? ''}
                                        aria-invalid={
                                            !!errors.birthday || undefined
                                        }
                                    />
                                    <InputError message={errors.birthday} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-email">
                                        Correo electrónico
                                    </FieldLabel>
                                    <Input
                                        id="employee-email"
                                        name="email"
                                        type="email"
                                        placeholder="nombre@empresa.com"
                                        defaultValue={employee?.email ?? ''}
                                        aria-invalid={
                                            !!errors.email || undefined
                                        }
                                    />
                                    <InputError message={errors.email} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-phone">
                                        Teléfono
                                    </FieldLabel>
                                    <Input
                                        id="employee-phone"
                                        name="phone"
                                        type="tel"
                                        maxLength={20}
                                        defaultValue={employee?.phone ?? ''}
                                        aria-invalid={
                                            !!errors.phone || undefined
                                        }
                                    />
                                    <InputError message={errors.phone} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-gender">
                                        Género
                                    </FieldLabel>
                                    <Select
                                        name="gender"
                                        defaultValue={employee?.gender ?? ''}
                                    >
                                        <SelectTrigger
                                            id="employee-gender"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors.gender || undefined
                                            }
                                        >
                                            <SelectValue placeholder="Selecciona" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {genderOptions.map((option) => (
                                                <SelectItem
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.gender} />
                                </Field>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field>
                                    <FieldLabel htmlFor="employee-workspace">
                                        Área de trabajo
                                    </FieldLabel>
                                    <Select
                                        name="workspace[id]"
                                        value={workspaceId}
                                        onValueChange={handleWorkspaceChange}
                                    >
                                        <SelectTrigger
                                            id="employee-workspace"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors['workspace.id'] ||
                                                undefined
                                            }
                                        >
                                            <SelectValue placeholder="Selecciona el área" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {workspaces.length === 0 ? (
                                                <p className="px-2 py-1.5 text-sm text-muted-foreground">
                                                    La empresa no tiene áreas de
                                                    trabajo.
                                                </p>
                                            ) : (
                                                workspaces.map((workspace) => (
                                                    <SelectItem
                                                        key={workspace.id}
                                                        value={String(
                                                            workspace.id,
                                                        )}
                                                    >
                                                        {workspace.name}
                                                    </SelectItem>
                                                ))
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors['workspace.id']}
                                    />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-position">
                                        Cargo
                                    </FieldLabel>
                                    <Select
                                        name="position[id]"
                                        value={positionId}
                                        onValueChange={setPositionId}
                                        disabled={!workspaceId}
                                    >
                                        <SelectTrigger
                                            id="employee-position"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors['position.id'] ||
                                                undefined
                                            }
                                        >
                                            <SelectValue
                                                placeholder={
                                                    workspaceId
                                                        ? 'Selecciona el cargo'
                                                        : 'Primero elige un área'
                                                }
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {positions.length === 0 ? (
                                                <p className="px-2 py-1.5 text-sm text-muted-foreground">
                                                    El área no tiene cargos.
                                                </p>
                                            ) : (
                                                positions.map((position) => (
                                                    <SelectItem
                                                        key={position.id}
                                                        value={String(
                                                            position.id,
                                                        )}
                                                    >
                                                        {position.name}
                                                    </SelectItem>
                                                ))
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors['position.id']}
                                    />
                                </Field>
                            </div>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Guardar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
