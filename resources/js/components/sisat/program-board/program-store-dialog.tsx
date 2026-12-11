import { Form } from '@inertiajs/react';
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
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import { monthName } from './format';

type ProgramStoreDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    year: number;
    suggestions: string[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

const MONTHS = Array.from({ length: 12 }, (_, index) => index + 1);

/** Programs an activity in a month of the year the board shows. */
export default function ProgramStoreDialog({
    module,
    activity,
    year,
    suggestions,
    open,
    onOpenChange,
}: ProgramStoreDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Programar actividad · {year}</DialogTitle>
                    <DialogDescription>
                        Escribe la actividad o elige una sugerencia.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({ module, activity })}
                    transform={(data) => ({ ...data, step: 'store', year })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="program-name">
                                    Actividad
                                </FieldLabel>
                                <Input
                                    id="program-name"
                                    name="name"
                                    required
                                    maxLength={160}
                                    list="program-suggestions"
                                    placeholder="Escriba o elija una sugerencia"
                                    aria-invalid={!!errors.name || undefined}
                                />
                                <datalist id="program-suggestions">
                                    {suggestions.map((suggestion) => (
                                        <option
                                            key={suggestion}
                                            value={suggestion}
                                        />
                                    ))}
                                </datalist>
                                <InputError message={errors.name} />
                            </Field>

                            <div className="grid grid-cols-2 gap-4">
                                <Field>
                                    <FieldLabel htmlFor="program-month">
                                        Mes
                                    </FieldLabel>
                                    <Select name="month" required>
                                        <SelectTrigger
                                            id="program-month"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors.month || undefined
                                            }
                                        >
                                            <SelectValue placeholder="Selecciona" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {MONTHS.map((month) => (
                                                <SelectItem
                                                    key={month}
                                                    value={String(month)}
                                                >
                                                    {monthName(month)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.month} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="program-invited">
                                        Convocados
                                    </FieldLabel>
                                    <Input
                                        id="program-invited"
                                        name="invited"
                                        type="number"
                                        min={1}
                                        required
                                        aria-invalid={
                                            !!errors.invited || undefined
                                        }
                                    />
                                    <InputError message={errors.invited} />
                                </Field>
                            </div>
                            <InputError message={errors.year} />

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="ghost">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Programar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
