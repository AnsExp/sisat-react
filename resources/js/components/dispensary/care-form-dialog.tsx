import { Form } from '@inertiajs/react';
import { useState } from 'react';
import DispensaryCareController from '@/actions/App/Http/Controllers/DispensaryCareController';
import EmployeeSearchField from '@/components/absences/employee-search-field';
import CieSearchField from '@/components/cie-search-field';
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
import { isoDate } from '@/components/vulnerability-groups/date-range';
import type {
    DispensaryCare,
    DispensaryCareDisposition,
    DispensaryCareType,
    DispensaryOption,
    Employee,
    MedicalKit,
} from '@/types';
import MedicationsField from './medications-field';
import { vitalSignFields } from './vital-signs';

type CareFormDialogProps = {
    /** Care to edit; a new one when it is null. */
    care: DispensaryCare | null;
    types: DispensaryOption<DispensaryCareType>[];
    dispositions: DispensaryOption<DispensaryCareDisposition>[];
    /** Medications of the company, with their current stock. */
    kits: MedicalKit[];
    onClose: () => void;
};

function OptionField({
    name,
    label,
    options,
    defaultValue,
    error,
}: {
    name: string;
    label: string;
    options: DispensaryOption<string>[];
    defaultValue?: string;
    error?: string;
}) {
    return (
        <Field>
            <FieldLabel htmlFor={`care-${name}`}>{label}</FieldLabel>
            <Select name={name} defaultValue={defaultValue} required>
                <SelectTrigger
                    id={`care-${name}`}
                    className="w-full"
                    aria-invalid={!!error || undefined}
                >
                    <SelectValue placeholder="Selecciona una opción" />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </Field>
    );
}

/**
 * Registers a care of the dispensary (searching first for the employee) or
 * edits one. The page must offer the optional `employeeOptions` prop.
 */
export default function CareFormDialog({
    care,
    types,
    dispositions,
    kits,
    onClose,
}: CareFormDialogProps) {
    const [employee, setEmployee] = useState<Employee | undefined>(
        care?.employee,
    );
    const [date, setDate] = useState(care?.date ?? isoDate(new Date()));

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {care ? 'Editar atención' : 'Registrar atención'}
                    </DialogTitle>
                    <DialogDescription>
                        {care
                            ? `Atención de ${care.employee.full_name}.`
                            : 'Busca al empleado y registra su atención en el dispensario.'}
                    </DialogDescription>
                </DialogHeader>

                {!care && (
                    <EmployeeSearchField
                        selected={employee}
                        onSelectedChange={setEmployee}
                    />
                )}

                {!employee ? (
                    <p className="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground">
                        Selecciona un empleado para registrar la atención.
                    </p>
                ) : (
                    <Form
                        key={employee.key}
                        {...(care
                            ? DispensaryCareController.update.form(care.id)
                            : DispensaryCareController.store.form(
                                  employee.key,
                              ))}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="grid gap-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field>
                                        <FieldLabel htmlFor="care-date">
                                            Fecha
                                        </FieldLabel>
                                        <Input
                                            id="care-date"
                                            name="date"
                                            type="date"
                                            required
                                            max={isoDate(new Date())}
                                            value={date}
                                            onChange={(event) =>
                                                setDate(event.target.value)
                                            }
                                            aria-invalid={
                                                !!errors.date || undefined
                                            }
                                        />
                                        <InputError message={errors.date} />
                                    </Field>
                                    <OptionField
                                        name="type"
                                        label="Tipo de atención"
                                        options={types}
                                        defaultValue={care?.type}
                                        error={errors.type}
                                    />
                                </div>

                                <Field>
                                    <FieldLabel htmlFor="care-reason">
                                        Motivo de consulta
                                    </FieldLabel>
                                    <Textarea
                                        id="care-reason"
                                        name="reason"
                                        rows={2}
                                        required
                                        maxLength={2000}
                                        defaultValue={care?.reason}
                                        aria-invalid={
                                            !!errors.reason || undefined
                                        }
                                    />
                                    <InputError message={errors.reason} />
                                </Field>

                                <fieldset className="grid gap-3 rounded-lg border p-3">
                                    <legend className="px-1 text-sm font-medium">
                                        Signos vitales
                                    </legend>
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        {vitalSignFields.map((field) => {
                                            const id = `care-${field.name}`;
                                            const error =
                                                errors[
                                                    `vital_signs.${field.name}`
                                                ];

                                            return (
                                                <Field key={field.name}>
                                                    <FieldLabel htmlFor={id}>
                                                        {field.label} (
                                                        {field.unit})
                                                    </FieldLabel>
                                                    <Input
                                                        id={id}
                                                        required
                                                        name={`vital_signs[${field.name}]`}
                                                        type={
                                                            field.number
                                                                ? 'number'
                                                                : 'text'
                                                        }
                                                        {...field.number}
                                                        placeholder={
                                                            field.placeholder
                                                        }
                                                        defaultValue={
                                                            care?.vital_signs[
                                                                field.name
                                                            ]
                                                        }
                                                        aria-invalid={
                                                            !!error || undefined
                                                        }
                                                    />
                                                    <InputError
                                                        message={error}
                                                    />
                                                </Field>
                                            );
                                        })}
                                    </div>
                                </fieldset>

                                <Field>
                                    <FieldLabel htmlFor="care-evaluation">
                                        Evaluación física
                                    </FieldLabel>
                                    <Textarea
                                        id="care-evaluation"
                                        name="evaluation_physical"
                                        rows={3}
                                        required
                                        maxLength={5000}
                                        defaultValue={care?.evaluation_physical}
                                        aria-invalid={
                                            !!errors.evaluation_physical ||
                                            undefined
                                        }
                                    />
                                    <InputError
                                        message={errors.evaluation_physical}
                                    />
                                </Field>

                                <CieSearchField
                                    label="Diagnóstico CIE-10"
                                    name="diagnosis_code"
                                    defaultCode={care?.diagnosis.code}
                                    invalid={!!errors.diagnosis_code}
                                >
                                    <InputError
                                        message={errors.diagnosis_code}
                                    />
                                </CieSearchField>

                                <MedicationsField
                                    kits={kits}
                                    handedOut={care?.medications}
                                    errors={errors}
                                />

                                <Field>
                                    <FieldLabel htmlFor="care-instructions">
                                        Indicaciones al empleado (opcional)
                                    </FieldLabel>
                                    <Textarea
                                        id="care-instructions"
                                        name="instructions"
                                        rows={3}
                                        maxLength={5000}
                                        placeholder="Dosis, frecuencia, cuidados…"
                                        defaultValue={care?.instructions ?? ''}
                                        aria-invalid={
                                            !!errors.instructions || undefined
                                        }
                                    />
                                    <InputError message={errors.instructions} />
                                </Field>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <OptionField
                                        name="disposition"
                                        label="Disposición"
                                        options={dispositions}
                                        defaultValue={care?.disposition}
                                        error={errors.disposition}
                                    />
                                    <Field>
                                        <FieldLabel htmlFor="care-next-date">
                                            Próximo control (opcional)
                                        </FieldLabel>
                                        <Input
                                            id="care-next-date"
                                            name="next_date"
                                            type="date"
                                            min={date || undefined}
                                            defaultValue={care?.next_date ?? ''}
                                            aria-invalid={
                                                !!errors.next_date || undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.next_date}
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
                                        {care
                                            ? 'Guardar cambios'
                                            : 'Registrar atención'}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
