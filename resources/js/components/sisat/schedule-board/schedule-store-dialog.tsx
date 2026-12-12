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
import type { ScheduleBoardConfig } from './types';

type ScheduleStoreDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    board: ScheduleBoardConfig;
    /** YYYY-MM */
    currentMonth: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Adds an item to the schedule, with its frequency and its first month. */
export default function ScheduleStoreDialog({
    module,
    activity,
    board,
    currentMonth,
    open,
    onOpenChange,
}: ScheduleStoreDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        Agregar {board.item.toLowerCase()}
                    </DialogTitle>
                    <DialogDescription>
                        Los meses por verificar se calculan desde la primera
                        verificación, según la frecuencia.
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
                            <Field>
                                <FieldLabel htmlFor="schedule-name">
                                    {board.item}
                                </FieldLabel>
                                <Input
                                    id="schedule-name"
                                    name="name"
                                    required
                                    maxLength={120}
                                    list="schedule-suggestions"
                                    placeholder="Escribe o elige una sugerencia"
                                    aria-invalid={!!errors.name || undefined}
                                />
                                <datalist id="schedule-suggestions">
                                    {board.suggestions.map((suggestion) => (
                                        <option
                                            key={suggestion}
                                            value={suggestion}
                                        />
                                    ))}
                                </datalist>
                                <InputError message={errors.name} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="schedule-frequency">
                                    Frecuencia de verificación
                                </FieldLabel>
                                <Select name="frequency" required>
                                    <SelectTrigger
                                        id="schedule-frequency"
                                        className="w-full"
                                        aria-invalid={
                                            !!errors.frequency || undefined
                                        }
                                    >
                                        <SelectValue placeholder="Selecciona" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {board.frequencies.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.frequency} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="schedule-start">
                                    Primera verificación
                                </FieldLabel>
                                <Input
                                    id="schedule-start"
                                    name="start"
                                    type="month"
                                    required
                                    defaultValue={currentMonth}
                                    placeholder="AAAA-MM"
                                    aria-invalid={!!errors.start || undefined}
                                />
                                <InputError message={errors.start} />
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
