import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { today } from '@/components/sisat/case-board/format';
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
import { Textarea } from '@/components/ui/textarea';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { IncidentEmployee, WorkIncidentTypeOption } from './types';

type IncidentStoreDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    workIncidentTypes: WorkIncidentTypeOption[];
    /** Undefined while the deferred prop loads. */
    employees?: IncidentEmployee[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
};

/**
 * Registers a new case of the board. The case starts in the first stage
 * and closes the dialog once the server accepts it.
 */
export default function IncidentStoreDialog({
    module,
    activity,
    workIncidentTypes,
    employees,
    open,
    onOpenChange,
    trigger,
}: IncidentStoreDialogProps) {
    const isLoadingEmployees = employees === undefined;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Nuevo caso</DialogTitle>
                    <DialogDescription>
                        Registra el accidente, la enfermedad ocupacional o el
                        incidente de un trabajador.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({ module, activity })}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <input type="hidden" name="step" value="store" />

                            <Field>
                                <FieldLabel htmlFor="incident-type">
                                    Tipo de incidente
                                </FieldLabel>
                                <Select name="work_incident" required>
                                    <SelectTrigger
                                        id="incident-type"
                                        className="w-full"
                                        aria-invalid={
                                            !!errors.work_incident || undefined
                                        }
                                    >
                                        <SelectValue placeholder="Selecciona el tipo" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {workIncidentTypes.map((type) => (
                                            <SelectItem
                                                key={type.value}
                                                value={type.value}
                                            >
                                                {type.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.work_incident} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="incident-employee">
                                    Trabajador
                                </FieldLabel>
                                <Select
                                    name="employee[id]"
                                    required
                                    disabled={isLoadingEmployees}
                                >
                                    <SelectTrigger
                                        id="incident-employee"
                                        className="w-full"
                                        aria-invalid={
                                            !!errors['employee.id'] || undefined
                                        }
                                    >
                                        <SelectValue
                                            placeholder={
                                                isLoadingEmployees
                                                    ? 'Cargando trabajadores...'
                                                    : 'Selecciona el trabajador'
                                            }
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {employees?.length === 0 ? (
                                            <p className="px-2 py-1.5 text-sm text-muted-foreground">
                                                La empresa no tiene
                                                trabajadores.
                                            </p>
                                        ) : (
                                            employees?.map((employee) => (
                                                <SelectItem
                                                    key={employee.id}
                                                    value={String(employee.id)}
                                                >
                                                    {employee.full_name}
                                                </SelectItem>
                                            ))
                                        )}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors['employee.id']} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="incident-date">
                                    Fecha del suceso
                                </FieldLabel>
                                <Input
                                    id="incident-date"
                                    name="date"
                                    type="date"
                                    required
                                    max={today()}
                                    aria-invalid={!!errors.date || undefined}
                                />
                                <InputError message={errors.date} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="incident-description">
                                    Descripción
                                </FieldLabel>
                                <Textarea
                                    id="incident-description"
                                    name="description"
                                    rows={3}
                                    placeholder="Descripción del suceso"
                                    aria-invalid={
                                        !!errors.description || undefined
                                    }
                                />
                                <InputError message={errors.description} />
                            </Field>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="ghost">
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
