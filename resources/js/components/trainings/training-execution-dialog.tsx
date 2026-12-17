import { Form } from "@inertiajs/react";
import TrainingController from "@/actions/App/Http/Controllers/TrainingController";
import InputError from "@/components/input-error";
import { today } from "@/components/sisat/case-board/format";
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
import { Field, FieldDescription, FieldLabel } from "@/components/ui/field";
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

type TrainingExecutionDialogProps = {
    /** Training being executed; null closes the dialog. */
    training: Training | null;
    modes: TrainingOption[];
    onClose: () => void;
};

/**
 * Registers the execution of a training: date, modality, participants and
 * the result of the evaluation, plus an optional evidence. On an executed
 * training it corrects the execution; a new evidence is added to the
 * previous ones.
 */
export default function TrainingExecutionDialog({
    training,
    modes,
    onClose,
}: TrainingExecutionDialogProps) {
    const isExecuted = training?.executed_at != null;

    return (
        <Dialog
            open={training !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {isExecuted
                            ? "Corregir ejecución"
                            : "Registrar ejecución"}
                    </DialogTitle>
                    <DialogDescription>
                        {training?.activity} · {training?.called} convocados
                    </DialogDescription>
                </DialogHeader>

                {training && (
                    <Form
                        key={training.id}
                        {...TrainingController.execute.form(training.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid grid-cols-2 gap-4">
                                    <Field>
                                        <FieldLabel htmlFor="execution-date">
                                            Fecha de ejecución
                                        </FieldLabel>
                                        <Input
                                            id="execution-date"
                                            name="executed_at"
                                            type="date"
                                            required
                                            max={today()}
                                            defaultValue={
                                                training.executed_at ?? today()
                                            }
                                            aria-invalid={
                                                !!errors.executed_at ||
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.executed_at}
                                        />
                                    </Field>
                                    <Field>
                                        <FieldLabel htmlFor="execution-mode">
                                            Modalidad
                                        </FieldLabel>
                                        <Select
                                            name="mode"
                                            required
                                            defaultValue={
                                                training.mode ?? undefined
                                            }
                                        >
                                            <SelectTrigger
                                                id="execution-mode"
                                                className="w-full"
                                                aria-invalid={
                                                    !!errors.mode || undefined
                                                }
                                            >
                                                <SelectValue placeholder="Selecciona" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {modes.map((mode) => (
                                                    <SelectItem
                                                        key={mode.value}
                                                        value={mode.value}
                                                    >
                                                        {mode.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError message={errors.mode} />
                                    </Field>
                                </div>

                                <div className="grid grid-cols-3 gap-4">
                                    <Field>
                                        <FieldLabel htmlFor="execution-participants">
                                            Participantes
                                        </FieldLabel>
                                        <Input
                                            id="execution-participants"
                                            name="participants"
                                            type="number"
                                            min={0}
                                            required
                                            defaultValue={
                                                training.participants ??
                                                undefined
                                            }
                                            aria-invalid={
                                                !!errors.participants ||
                                                undefined
                                            }
                                        />
                                    </Field>
                                    <Field>
                                        <FieldLabel htmlFor="execution-evaluated">
                                            Evaluados
                                        </FieldLabel>
                                        <Input
                                            id="execution-evaluated"
                                            name="evaluated"
                                            type="number"
                                            min={0}
                                            required
                                            defaultValue={
                                                training.evaluated ?? undefined
                                            }
                                            aria-invalid={
                                                !!errors.evaluated || undefined
                                            }
                                        />
                                    </Field>
                                    <Field>
                                        <FieldLabel htmlFor="execution-approved">
                                            Aprobados
                                        </FieldLabel>
                                        <Input
                                            id="execution-approved"
                                            name="approved"
                                            type="number"
                                            min={0}
                                            required
                                            defaultValue={
                                                training.approved ?? undefined
                                            }
                                            aria-invalid={
                                                !!errors.approved || undefined
                                            }
                                        />
                                    </Field>
                                </div>
                                <InputError
                                    message={
                                        errors.participants ??
                                        errors.evaluated ??
                                        errors.approved
                                    }
                                />
                                <p className="-mt-2 text-xs text-muted-foreground">
                                    Si no hubo evaluación, registra 0 en
                                    evaluados y aprobados.
                                </p>

                                <Field>
                                    <FieldLabel htmlFor="execution-document">
                                        Evidencia (PDF, opcional)
                                    </FieldLabel>
                                    <Input
                                        id="execution-document"
                                        name="document"
                                        type="file"
                                        accept="application/pdf"
                                        aria-invalid={
                                            !!errors.document || undefined
                                        }
                                    />
                                    <FieldDescription>
                                        Tamaño máximo: 2 MB.
                                        {training.documents.length > 0 &&
                                            " Se agrega a las evidencias anteriores."}
                                    </FieldDescription>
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
                                        {isExecuted ? "Guardar" : "Registrar"}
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
