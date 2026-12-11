import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { today } from '@/components/sisat/case-board/format';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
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
import type { WorkerOption, WorkerRow, WorkersBoardConfig } from './types';

type WorkerRecordDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    config: WorkersBoardConfig;
    open: boolean;
    /**
     * Row the dialog was opened from: its employee can not be changed and
     * its current record fills the form. Null to choose the employee.
     */
    row: WorkerRow | null;
    /** Undefined while the deferred prop loads. */
    employees?: WorkerOption[];
    onClose: () => void;
};

/**
 * Registers or updates the record of an employee. When the employee
 * already had one, the server keeps the previous one in its history.
 */
export default function WorkerRecordDialog({
    module,
    activity,
    config,
    open,
    row,
    employees,
    onClose,
}: WorkerRecordDialogProps) {
    const record = row?.record ?? null;

    return (
        <Dialog open={open} onOpenChange={(isOpen) => !isOpen && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{config.action}</DialogTitle>
                    <DialogDescription>
                        {record
                            ? 'El registro anterior se conserva en el historial.'
                            : 'Registra el resultado del trabajador.'}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={row?.employee.id ?? 'new'}
                    action={sisat.result({ module, activity })}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="worker-employee">
                                    Trabajador
                                </FieldLabel>
                                {row ? (
                                    <>
                                        <input
                                            type="hidden"
                                            name="employee[id]"
                                            value={row.employee.id}
                                        />
                                        <Input
                                            id="worker-employee"
                                            value={row.employee.full_name}
                                            disabled
                                        />
                                    </>
                                ) : (
                                    <Select
                                        name="employee[id]"
                                        required
                                        disabled={employees === undefined}
                                    >
                                        <SelectTrigger
                                            id="worker-employee"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors['employee.id'] ||
                                                undefined
                                            }
                                        >
                                            <SelectValue
                                                placeholder={
                                                    employees === undefined
                                                        ? 'Cargando trabajadores...'
                                                        : 'Selecciona el trabajador'
                                                }
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {employees?.map((employee) => (
                                                <SelectItem
                                                    key={employee.id}
                                                    value={String(employee.id)}
                                                >
                                                    {employee.full_name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                )}
                                <InputError message={errors['employee.id']} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="worker-date">
                                    Fecha
                                </FieldLabel>
                                <Input
                                    id="worker-date"
                                    name="date"
                                    type="date"
                                    required
                                    max={today()}
                                    defaultValue={today()}
                                    aria-invalid={!!errors.date || undefined}
                                />
                                <InputError message={errors.date} />
                            </Field>

                            {config.fields.length > 0 && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {config.fields.map((field) => {
                                        const id = `worker-field-${field.key}`;
                                        const name = `fields[${field.key}]`;
                                        const error =
                                            errors[`fields.${field.key}`];
                                        const value =
                                            record?.fields[field.key] ?? '';

                                        return (
                                            <Field key={field.key}>
                                                <FieldLabel htmlFor={id}>
                                                    {field.label}
                                                </FieldLabel>
                                                {field.type === 'date' ? (
                                                    <Input
                                                        id={id}
                                                        name={name}
                                                        type="date"
                                                        defaultValue={value}
                                                        aria-invalid={
                                                            !!error || undefined
                                                        }
                                                    />
                                                ) : (
                                                    <Select
                                                        name={name}
                                                        defaultValue={
                                                            value || undefined
                                                        }
                                                    >
                                                        <SelectTrigger
                                                            id={id}
                                                            className="w-full"
                                                            aria-invalid={
                                                                !!error ||
                                                                undefined
                                                            }
                                                        >
                                                            <SelectValue placeholder="Selecciona" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            {field.options.map(
                                                                (option) => (
                                                                    <SelectItem
                                                                        key={
                                                                            option
                                                                        }
                                                                        value={
                                                                            option
                                                                        }
                                                                    >
                                                                        {option}
                                                                    </SelectItem>
                                                                ),
                                                            )}
                                                        </SelectContent>
                                                    </Select>
                                                )}
                                                <InputError message={error} />
                                            </Field>
                                        );
                                    })}
                                </div>
                            )}

                            <Field>
                                <FieldLabel htmlFor="worker-state">
                                    Resultado
                                </FieldLabel>
                                <Select
                                    name="state"
                                    required
                                    defaultValue={record?.state}
                                >
                                    <SelectTrigger
                                        id="worker-state"
                                        className="w-full"
                                        aria-invalid={
                                            !!errors.state || undefined
                                        }
                                    >
                                        <SelectValue placeholder="Selecciona el resultado" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {config.states.map((state) => (
                                            <SelectItem
                                                key={state.key}
                                                value={state.key}
                                            >
                                                {state.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.state} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="worker-notes">
                                    Observaciones
                                </FieldLabel>
                                <Textarea
                                    id="worker-notes"
                                    name="notes"
                                    rows={2}
                                    placeholder="Opcional"
                                    defaultValue={record?.notes ?? ''}
                                    aria-invalid={!!errors.notes || undefined}
                                />
                                <InputError message={errors.notes} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="worker-document">
                                    Evidencia (PDF, opcional)
                                </FieldLabel>
                                <Input
                                    id="worker-document"
                                    name="document"
                                    type="file"
                                    accept="application/pdf"
                                    aria-invalid={
                                        !!errors.document || undefined
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Tamaño máximo: 2 MB.
                                </p>
                                <InputError message={errors.document} />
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
