import { Form } from '@inertiajs/react';
import { useState } from 'react';
import HolidayController from '@/actions/App/Http/Controllers/HolidayController';
import DatePicker from '@/components/date-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Holiday } from '@/types';

type HolidayFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Holiday to edit; a new one when it is null. */
    holiday: Holiday | null;
    /** Date the form starts with when it creates a holiday. */
    defaultDate: string;
};

/**
 * Registers or edits a holiday of the current company: its date, its name
 * and whether it repeats every year. It closes itself once the server
 * accepts it.
 */
export default function HolidayFormDialog({
    open,
    onOpenChange,
    holiday,
    defaultDate,
}: HolidayFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {holiday ? 'Editar día festivo' : 'Nuevo día festivo'}
                    </DialogTitle>
                    <DialogDescription>
                        Solo para esta empresa. No cuenta como día hábil en los
                        plazos legales.
                    </DialogDescription>
                </DialogHeader>

                {open && (
                    <HolidayForm
                        holiday={holiday}
                        defaultDate={defaultDate}
                        onSaved={() => onOpenChange(false)}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

function HolidayForm({
    holiday,
    defaultDate,
    onSaved,
}: {
    holiday: Holiday | null;
    defaultDate: string;
    onSaved: () => void;
}) {
    const [repeats, setRepeats] = useState(holiday ? !holiday.once : false);

    return (
        <Form
            {...(holiday
                ? HolidayController.update.form(holiday.id)
                : HolidayController.store.form())}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
            className="grid gap-4"
        >
            {({ processing, errors }) => (
                <>
                    <Field>
                        <FieldLabel htmlFor="holiday-name">Nombre</FieldLabel>
                        <Input
                            id="holiday-name"
                            name="name"
                            required
                            autoFocus
                            maxLength={255}
                            defaultValue={holiday?.name}
                            placeholder="Aniversario de la empresa"
                            aria-invalid={!!errors.name || undefined}
                        />
                        <InputError message={errors.name} />
                    </Field>

                    <Field>
                        <FieldLabel htmlFor="holiday-date">Fecha</FieldLabel>
                        <DatePicker
                            id="holiday-date"
                            name="date"
                            required
                            defaultValue={holiday?.date ?? defaultDate}
                            aria-invalid={!!errors.date || undefined}
                        />
                        <InputError message={errors.date} />
                    </Field>

                    <input
                        type="hidden"
                        name="once"
                        value={repeats ? '0' : '1'}
                    />
                    <Field orientation="horizontal">
                        <Checkbox
                            id="holiday-repeats"
                            checked={repeats}
                            onCheckedChange={(checked) =>
                                setRepeats(checked === true)
                            }
                        />
                        <div className="grid gap-1">
                            <FieldLabel htmlFor="holiday-repeats">
                                Se repite cada año
                            </FieldLabel>
                            <FieldDescription>
                                {repeats
                                    ? 'Mismo día y mes todos los años, desde el año de la fecha.'
                                    : 'Solo en esta fecha: un evento pasajero.'}
                            </FieldDescription>
                        </div>
                    </Field>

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
    );
}
