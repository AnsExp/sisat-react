import { Form } from '@inertiajs/react';
import DatePicker from '@/components/date-picker';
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
import { Spinner } from '@/components/ui/spinner';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { ProgramItem } from './types';

type ProgramExecutionDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    /** Activity being executed; null closes the dialog. */
    item: ProgramItem | null;
    onClose: () => void;
};

/**
 * Registers the execution of a programmed activity: its date, the
 * participants and the evidence. The invited ones are the programmed ones.
 */
export default function ProgramExecutionDialog({
    module,
    activity,
    item,
    onClose,
}: ProgramExecutionDialogProps) {
    return (
        <Dialog
            open={item !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Registrar ejecución</DialogTitle>
                    <DialogDescription>{item?.name}</DialogDescription>
                </DialogHeader>

                {item && (
                    <Form
                        key={item.id}
                        action={sisat.result({ module, activity })}
                        transform={(data) => ({
                            ...data,
                            step: 'execute',
                            result: { id: item.id },
                        })}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <InputError message={errors['result.id']} />

                                <Field>
                                    <FieldLabel htmlFor="execution-date">
                                        Fecha de ejecución
                                    </FieldLabel>
                                    <DatePicker
                                        id="execution-date"
                                        name="date"
                                        required
                                        max={today()}
                                        defaultValue={today()}
                                        aria-invalid={
                                            !!errors.date || undefined
                                        }
                                    />
                                    <InputError message={errors.date} />
                                </Field>

                                <div className="grid grid-cols-2 gap-4">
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
                                            aria-invalid={
                                                !!errors.participants ||
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.participants}
                                        />
                                    </Field>
                                    <Field>
                                        <FieldLabel htmlFor="execution-invited">
                                            Convocados
                                        </FieldLabel>
                                        <Input
                                            id="execution-invited"
                                            value={item.invited}
                                            disabled
                                            readOnly
                                        />
                                    </Field>
                                </div>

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
                                        Registrar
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
