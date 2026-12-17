import { Form } from "@inertiajs/react";
import TrainingController from "@/actions/App/Http/Controllers/TrainingController";
import InputError from "@/components/input-error";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Field, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";
import type { Training, TrainingOption } from "./types";

type TrainingFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Training being edited; null programs a new one in the year. */
    training: Training | null;
    year: number;
    months: TrainingOption[];
    suggestions: string[];
};

/**
 * Programs a training in a month of the year the board shows, or changes
 * the program of an existing one.
 */
export default function TrainingFormDialog({
    open,
    onOpenChange,
    training,
    year,
    months,
    suggestions,
}: TrainingFormDialogProps) {
    const form = training
        ? TrainingController.update.form(training.id)
        : TrainingController.store.form();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {training
                            ? "Editar capacitación"
                            : "Programar capacitación"}{" "}
                        · {training?.year ?? year}
                    </DialogTitle>
                    <DialogDescription>
                        Escribe el tema o elige una sugerencia.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={training?.id ?? "new"}
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                type="hidden"
                                name="year"
                                value={training?.year ?? year}
                            />
                            <Field>
                                <FieldLabel htmlFor="training-activity">
                                    Tema
                                </FieldLabel>
                                <Input
                                    id="training-activity"
                                    name="activity"
                                    required
                                    maxLength={160}
                                    defaultValue={training?.activity}
                                    list="training-suggestions"
                                    placeholder="Escribe o elige una sugerencia"
                                    aria-invalid={
                                        !!errors.activity || undefined
                                    }
                                />
                                <datalist id="training-suggestions">
                                    {suggestions.map((suggestion) => (
                                        <option
                                            key={suggestion}
                                            value={suggestion}
                                        />
                                    ))}
                                </datalist>
                                <InputError message={errors.activity} />
                            </Field>

                            <div className="grid grid-cols-2 gap-4">
                                <Field>
                                    <FieldLabel htmlFor="training-month">
                                        Mes
                                    </FieldLabel>
                                    <Select
                                        name="month"
                                        required
                                        defaultValue={training?.month}
                                    >
                                        <SelectTrigger
                                            id="training-month"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors.month || undefined
                                            }
                                        >
                                            <SelectValue placeholder="Selecciona" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {months.map((month) => (
                                                <SelectItem
                                                    key={month.value}
                                                    value={month.value}
                                                >
                                                    {month.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.month} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="training-called">
                                        Convocados
                                    </FieldLabel>
                                    <Input
                                        id="training-called"
                                        name="called"
                                        type="number"
                                        min={Math.max(
                                            1,
                                            training?.participants ?? 0,
                                        )}
                                        required
                                        defaultValue={training?.called}
                                        aria-invalid={
                                            !!errors.called || undefined
                                        }
                                    />
                                    <InputError message={errors.called} />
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
                                    {training ? "Guardar" : "Programar"}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
