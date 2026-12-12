import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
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
import { today } from './format';
import type { CaseEmployee, CaseTypeOption } from './types';

type CaseStoreDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    title: string;
    description: string;
    types: CaseTypeOption[];
    /** Name of the field of the type in the request. */
    typeField: string;
    typeLabel: string;
    dateLabel: string;
    /** Whether the case belongs to an employee. */
    hasEmployee: boolean;
    /** What the employee is in the case. */
    employeeLabel: string;
    /** Undefined while the deferred prop loads. */
    employees?: CaseEmployee[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
};

/**
 * Registers a new case of the board. The case starts in the first stage
 * and closes the dialog once the server accepts it.
 */
export default function CaseStoreDialog({
    module,
    activity,
    title,
    description,
    types,
    typeField,
    typeLabel,
    dateLabel,
    hasEmployee,
    employeeLabel,
    employees,
    open,
    onOpenChange,
    trigger,
}: CaseStoreDialogProps) {
    const isLoadingEmployees = employees === undefined;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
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
                                <FieldLabel htmlFor="case-type">
                                    {typeLabel}
                                </FieldLabel>
                                <Select name={typeField} required>
                                    <SelectTrigger
                                        id="case-type"
                                        className="w-full"
                                        aria-invalid={
                                            !!errors[typeField] || undefined
                                        }
                                    >
                                        <SelectValue placeholder="Selecciona el tipo" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {types.map((type) => (
                                            <SelectItem
                                                key={type.value}
                                                value={type.value}
                                            >
                                                {type.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors[typeField]} />
                            </Field>

                            {hasEmployee && (
                                <Field>
                                    <FieldLabel htmlFor="case-employee">
                                        {employeeLabel}
                                    </FieldLabel>
                                    <Select
                                        name="employee[id]"
                                        required
                                        disabled={isLoadingEmployees}
                                    >
                                        <SelectTrigger
                                            id="case-employee"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors['employee.id'] ||
                                                undefined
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
                                                        value={String(
                                                            employee.id,
                                                        )}
                                                    >
                                                        {employee.full_name}
                                                    </SelectItem>
                                                ))
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors['employee.id']}
                                    />
                                </Field>
                            )}

                            <Field>
                                <FieldLabel htmlFor="case-date">
                                    {dateLabel}
                                </FieldLabel>
                                <Input
                                    id="case-date"
                                    name="date"
                                    type="date"
                                    required
                                    max={today()}
                                    aria-invalid={!!errors.date || undefined}
                                />
                                <InputError message={errors.date} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="case-description">
                                    Descripción
                                </FieldLabel>
                                <Textarea
                                    id="case-description"
                                    name="description"
                                    rows={3}
                                    maxLength={5000}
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
