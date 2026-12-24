import { Form } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import DatePicker from '@/components/date-picker';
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
import type {
    ControlOption,
    ControlOptions,
    ControlSuggestions,
} from './types';

type MeasureStoreDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    options: ControlOptions;
    suggestions: ControlSuggestions;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Adds a control measure, planned until its state changes in the table. */
export default function MeasureStoreDialog({
    module,
    activity,
    options,
    suggestions,
    open,
    onOpenChange,
}: MeasureStoreDialogProps) {
    const hierarchy = options.hierarchy.map(({ value, label }, index) => ({
        value,
        label: `${index + 1}. ${label}`,
    }));

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Nueva medida de control</DialogTitle>
                    <DialogDescription>
                        Elige primero el nivel más alto posible: eliminación,
                        sustitución, ingeniería, administrativo y, por último,
                        EPP.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({ module, activity })}
                    transform={(data) => ({ ...data, step: 'store' })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <TextField
                                name="hazard"
                                label="Peligro / riesgo"
                                maxLength={160}
                                placeholder={`Ej.: ${suggestions.hazards[0] ?? 'Ruido'}`}
                                suggestions={suggestions.hazards}
                                error={errors.hazard}
                            />

                            <div className="grid gap-4 sm:grid-cols-2">
                                <SelectField
                                    name="level"
                                    label="Nivel de riesgo"
                                    options={options.levels}
                                    error={errors.level}
                                />
                                <SelectField
                                    name="hierarchy"
                                    label="Nivel de la jerarquía"
                                    options={hierarchy}
                                    error={errors.hierarchy}
                                />
                            </div>

                            <TextField
                                name="measure"
                                label="Medida"
                                maxLength={200}
                                suggestions={suggestions.measures}
                                error={errors.measure}
                            />

                            <div className="grid gap-4 sm:grid-cols-2">
                                <TextField
                                    name="owner"
                                    label="Responsable"
                                    maxLength={120}
                                    error={errors.owner}
                                />
                                <Field>
                                    <FieldLabel htmlFor="measure-due">
                                        Plazo
                                    </FieldLabel>
                                    <DatePicker
                                        id="measure-due"
                                        name="due"
                                        required
                                        defaultValue={`${new Date().getFullYear()}-12-31`}
                                        aria-invalid={!!errors.due || undefined}
                                    />
                                    <InputError message={errors.due} />
                                </Field>
                            </div>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="ghost">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Agregar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function TextField({
    name,
    label,
    error,
    suggestions,
    ...inputProps
}: {
    name: string;
    label: string;
    error?: string;
    suggestions?: string[];
} & ComponentProps<typeof Input>) {
    const id = `measure-${name}`;
    const listId = suggestions && `${id}-suggestions`;

    return (
        <Field>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>
            <Input
                id={id}
                name={name}
                required
                list={listId}
                aria-invalid={!!error || undefined}
                {...inputProps}
            />
            {suggestions && (
                <datalist id={listId}>
                    {suggestions.map((suggestion) => (
                        <option key={suggestion} value={suggestion} />
                    ))}
                </datalist>
            )}
            <InputError message={error} />
        </Field>
    );
}

function SelectField({
    name,
    label,
    options,
    error,
}: {
    name: string;
    label: string;
    options: ControlOption<string>[];
    error?: string;
}) {
    const id = `measure-${name}`;

    return (
        <Field>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>
            <Select name={name} required>
                <SelectTrigger
                    id={id}
                    className="w-full"
                    aria-invalid={!!error || undefined}
                >
                    <SelectValue placeholder="Selecciona" />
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
