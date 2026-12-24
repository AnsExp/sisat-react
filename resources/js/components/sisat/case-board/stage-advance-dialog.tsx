import { Form } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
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
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import { today } from './format';
import type { BoardCase, BoardStage } from './types';

type StageAdvanceDialogProps<TCase extends BoardCase> = {
    module: SisatModule;
    activity: SisatActivity;
    stages: BoardStage[];
    /** Case to move to its next stage; the dialog is closed while it is null. */
    boardCase: TCase | null;
    /** Short description of the case, under the title. */
    summary: (boardCase: TCase) => string;
    /** Closes the dialog: called on cancel and once the case advanced. */
    onClose: () => void;
};

/**
 * Moves a case to its next stage with the date, the details and an optional
 * PDF evidence. The stage the case was in is sent as "from", so the server
 * rejects it if someone else moved the case meanwhile.
 */
export default function StageAdvanceDialog<TCase extends BoardCase>({
    module,
    activity,
    stages,
    boardCase,
    summary,
    onClose,
}: StageAdvanceDialogProps<TCase>) {
    const fromIndex = stages.findIndex(
        ({ value }) => value === boardCase?.status,
    );
    const fromStage = stages[fromIndex] ?? null;
    const toStage = stages[fromIndex + 1] ?? null;

    return (
        <Dialog
            open={boardCase !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-3">
                        {fromStage?.label}
                        <ArrowRight className="size-4 text-muted-foreground" />
                        {toStage?.label}
                    </DialogTitle>
                    <DialogDescription>
                        {boardCase && summary(boardCase)}
                    </DialogDescription>
                </DialogHeader>

                {boardCase && (
                    <Form
                        action={sisat.result({ module, activity })}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="step"
                                    value="advance"
                                />
                                <input
                                    type="hidden"
                                    name="result[id]"
                                    value={boardCase.id}
                                />
                                <input
                                    type="hidden"
                                    name="from"
                                    value={boardCase.status}
                                />

                                <InputError
                                    message={errors['result.id'] ?? errors.from}
                                />

                                <Field>
                                    <FieldLabel htmlFor="stage-date">
                                        Fecha
                                    </FieldLabel>
                                    <DatePicker
                                        id="stage-date"
                                        name="date"
                                        required
                                        min={boardCase.date ?? undefined}
                                        max={today()}
                                        defaultValue={today()}
                                        aria-invalid={
                                            !!errors.date || undefined
                                        }
                                    />
                                    <InputError message={errors.date} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="stage-details">
                                        Detalle
                                    </FieldLabel>
                                    <Textarea
                                        id="stage-details"
                                        name="details"
                                        rows={3}
                                        required
                                        minLength={3}
                                        placeholder={toStage?.detail_hint}
                                        aria-invalid={
                                            !!errors.details || undefined
                                        }
                                    />
                                    <InputError message={errors.details} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="stage-document">
                                        Evidencia (PDF, opcional)
                                    </FieldLabel>
                                    <Input
                                        id="stage-document"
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
                                        Marcar como {toStage?.label}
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
