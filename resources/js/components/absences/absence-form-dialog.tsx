import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import AbsenceController from '@/actions/App/Http/Controllers/AbsenceController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { Absence, AbsenceCauseOption, Employee } from '@/types';
import { daysBetween, formatDays } from './absence-format';
import EmployeeSearchField from './employee-search-field';

type AbsenceFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    causes: AbsenceCauseOption[];
    /** Employee of the absence; without one, the form searches for it. */
    employee?: Employee;
    /** Absence to edit (with its employee); without one, a new one is registered. */
    absence?: Absence;
    trigger?: ReactNode;
};

/**
 * Dialog that registers or edits an absence: the employee (unless given),
 * the first and last day, the cause, an optional CIE-10 code, notes and
 * documents. Editing adds the documents sent to the ones it already has.
 */
export default function AbsenceFormDialog({
    open,
    onOpenChange,
    causes,
    employee,
    absence,
    trigger,
}: AbsenceFormDialogProps) {
    const [selectedEmployee, setSelectedEmployee] = useState<
        Employee | undefined
    >(employee);
    const [startsOn, setStartsOn] = useState(absence?.starts_on ?? '');
    const [endsOn, setEndsOn] = useState(absence?.ends_on ?? '');
    const [cause, setCause] = useState<string>(absence?.cause ?? '');
    const attachedDocuments = absence?.documents?.length ?? 0;
    const target = employee ?? selectedEmployee;
    const days =
        startsOn && endsOn && startsOn <= endsOn
            ? daysBetween(startsOn, endsOn)
            : null;
    const isMedical = causes.find(
        (option) => option.value === cause,
    )?.is_medical;

    const reset = () => {
        setSelectedEmployee(employee);
        setStartsOn(absence?.starts_on ?? '');
        setEndsOn(absence?.ends_on ?? '');
        setCause(absence?.cause ?? '');
    };

    const handleOpenChange = (isOpen: boolean) => {
        if (isOpen) {
            reset();
        }

        onOpenChange(isOpen);
    };

    const fields = (
        errors: Record<string, string>,
        processing: boolean,
    ): ReactNode => (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field>
                    <FieldLabel htmlFor="absence-starts-on">
                        Primer día de ausencia
                    </FieldLabel>
                    <Input
                        id="absence-starts-on"
                        name="starts_on"
                        type="date"
                        required
                        value={startsOn}
                        max={endsOn || undefined}
                        onChange={(event) => setStartsOn(event.target.value)}
                        aria-invalid={!!errors.starts_on || undefined}
                    />
                    <InputError message={errors.starts_on} />
                </Field>
                <Field>
                    <FieldLabel htmlFor="absence-ends-on">
                        Último día de ausencia
                    </FieldLabel>
                    <Input
                        id="absence-ends-on"
                        name="ends_on"
                        type="date"
                        required
                        value={endsOn}
                        min={startsOn || undefined}
                        onChange={(event) => setEndsOn(event.target.value)}
                        aria-invalid={!!errors.ends_on || undefined}
                    />
                    {days !== null && (
                        <FieldDescription>
                            {formatDays(days)} calendario.
                        </FieldDescription>
                    )}
                    <InputError message={errors.ends_on} />
                </Field>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <Field>
                    <FieldLabel htmlFor="absence-cause">Causa</FieldLabel>
                    <Select value={cause} onValueChange={setCause}>
                        <SelectTrigger
                            id="absence-cause"
                            className="w-full"
                            aria-invalid={!!errors.cause || undefined}
                        >
                            <SelectValue placeholder="Selecciona la causa" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectLabel>Causa médica</SelectLabel>
                                {causes
                                    .filter((option) => option.is_medical)
                                    .map((option) => (
                                        <SelectItem
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </SelectItem>
                                    ))}
                            </SelectGroup>
                            <SelectGroup>
                                <SelectLabel>Otras causas</SelectLabel>
                                {causes
                                    .filter((option) => !option.is_medical)
                                    .map((option) => (
                                        <SelectItem
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </SelectItem>
                                    ))}
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <input type="hidden" name="cause" value={cause} />
                    <InputError message={errors.cause} />
                </Field>
                <Field>
                    <FieldLabel htmlFor="absence-diagnosis-code">
                        Diagnóstico CIE-10 (opcional)
                    </FieldLabel>
                    <Input
                        id="absence-diagnosis-code"
                        name="diagnosis_code"
                        maxLength={10}
                        placeholder="p. ej. J06.9"
                        defaultValue={absence?.diagnosis_code ?? ''}
                        className="uppercase placeholder:normal-case"
                        aria-invalid={!!errors.diagnosis_code || undefined}
                    />
                    {isMedical && (
                        <FieldDescription>
                            Sirve para el análisis de morbilidad.
                        </FieldDescription>
                    )}
                    <InputError message={errors.diagnosis_code} />
                </Field>
            </div>

            <Field>
                <FieldLabel htmlFor="absence-notes">
                    Notas (opcional)
                </FieldLabel>
                <Textarea
                    id="absence-notes"
                    name="notes"
                    rows={3}
                    maxLength={1000}
                    defaultValue={absence?.notes ?? ''}
                    aria-invalid={!!errors.notes || undefined}
                />
                <InputError message={errors.notes} />
            </Field>

            <Field>
                <FieldLabel htmlFor="absence-documents">
                    Documentos (opcional)
                </FieldLabel>
                <Input
                    id="absence-documents"
                    name="documents[]"
                    type="file"
                    multiple
                    accept=".pdf,.jpg,.jpeg,.png"
                />
                <FieldDescription>
                    {attachedDocuments > 0
                        ? `Se agregan a los ${attachedDocuments} que ya tiene; en total, hasta 5 archivos PDF, JPG o PNG de 5 MB cada uno.`
                        : 'Certificado médico, permiso u otro respaldo. Hasta 5 archivos PDF, JPG o PNG de 5 MB cada uno.'}
                </FieldDescription>
                {Object.entries(errors)
                    .filter(([key]) => key.startsWith('documents'))
                    .map(([key, message]) => (
                        <InputError key={key} message={message} />
                    ))}
            </Field>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => handleOpenChange(false)}
                >
                    Cancelar
                </Button>
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {absence ? 'Guardar cambios' : 'Registrar ausencia'}
                </Button>
            </DialogFooter>
        </>
    );

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {absence ? 'Editar ausencia' : 'Registrar ausencia'}
                    </DialogTitle>
                    <DialogDescription>
                        {employee
                            ? `Días que ${employee.full_name} no trabajó.`
                            : 'Busca al empleado e ingresa los días que no trabajó.'}
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-4">
                    {!employee && (
                        <EmployeeSearchField
                            selected={selectedEmployee}
                            onSelectedChange={setSelectedEmployee}
                        />
                    )}

                    {target ? (
                        <Form
                            key={target.key}
                            {...(absence
                                ? AbsenceController.update.form({
                                      employee: target.key,
                                      absence: absence.id,
                                  })
                                : AbsenceController.store.form(target.key))}
                            options={{ preserveScroll: true }}
                            onSuccess={() => handleOpenChange(false)}
                            className="grid gap-4"
                        >
                            {({ errors, processing }) =>
                                fields(errors, processing)
                            }
                        </Form>
                    ) : (
                        <p className="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground">
                            Selecciona un empleado para registrar la ausencia.
                        </p>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}
