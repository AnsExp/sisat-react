import { Form } from '@inertiajs/react';
import DatePicker from '@/components/date-picker';
import InputError from '@/components/input-error';
import { formatCaseDate, today } from '@/components/sisat/case-board/format';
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
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { AccidentCase, ClosureReason } from './types';

/** Reason that needs the notice to the social security presented. */
const IESS_QUALIFIED = 'iess_qualified';

type ClosureDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    /** Case to close or reopen; the dialog is closed while it is null. */
    accident: AccidentCase | null;
    onClose: () => void;
};

function summary(accident: AccidentCase): string {
    return `Caso #${accident.id} · ${accident.work_incident_label} · ${formatCaseDate(accident.date)}`;
}

/**
 * Closes a case before its corrective actions are closed, with a reason,
 * the date, the details and an optional PDF evidence. "Calificado por el
 * IESS" needs the notice to the social security presented.
 */
export function CaseCloseDialog({
    module,
    activity,
    accident,
    reasons,
    onClose,
}: ClosureDialogProps & { reasons: ClosureReason[] }) {
    const noticePresented = accident?.stages.social_security != null;

    return (
        <Dialog
            open={accident !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Cerrar expediente</DialogTitle>
                    <DialogDescription>
                        {accident && summary(accident)}
                    </DialogDescription>
                </DialogHeader>

                {accident && (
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
                                    value="close"
                                />
                                <input
                                    type="hidden"
                                    name="result[id]"
                                    value={accident.id}
                                />

                                <InputError message={errors['result.id']} />

                                <Field>
                                    <FieldLabel>Motivo</FieldLabel>
                                    <RadioGroup
                                        name="reason"
                                        required
                                        className="grid gap-2"
                                    >
                                        {reasons.map((reason) => {
                                            const disabled =
                                                reason.value ===
                                                    IESS_QUALIFIED &&
                                                !noticePresented;

                                            return (
                                                <Label
                                                    key={reason.value}
                                                    className={cn(
                                                        'flex items-start gap-3 rounded-lg border p-3 leading-normal font-normal transition-colors has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5',
                                                        disabled
                                                            ? 'cursor-not-allowed opacity-50'
                                                            : 'cursor-pointer hover:bg-accent/50',
                                                    )}
                                                >
                                                    <RadioGroupItem
                                                        value={reason.value}
                                                        disabled={disabled}
                                                        className="mt-0.5"
                                                    />
                                                    <span className="grid gap-0.5">
                                                        <span className="font-medium">
                                                            {reason.label}
                                                        </span>
                                                        <span className="text-xs text-muted-foreground">
                                                            {disabled
                                                                ? 'Primero registra el aviso a seguridad social.'
                                                                : reason.description}
                                                        </span>
                                                    </span>
                                                </Label>
                                            );
                                        })}
                                    </RadioGroup>
                                    <InputError message={errors.reason} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="closure-date">
                                        Fecha de cierre
                                    </FieldLabel>
                                    <DatePicker
                                        id="closure-date"
                                        name="date"
                                        required
                                        min={accident.date ?? undefined}
                                        max={today()}
                                        defaultValue={today()}
                                        aria-invalid={
                                            !!errors.date || undefined
                                        }
                                    />
                                    <InputError message={errors.date} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="closure-details">
                                        Detalle
                                    </FieldLabel>
                                    <Textarea
                                        id="closure-details"
                                        name="details"
                                        rows={3}
                                        required
                                        minLength={3}
                                        placeholder="Por qué se cierra el expediente"
                                        aria-invalid={
                                            !!errors.details || undefined
                                        }
                                    />
                                    <InputError message={errors.details} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="closure-document">
                                        Evidencia (PDF, opcional)
                                    </FieldLabel>
                                    <Input
                                        id="closure-document"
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
                                        Cerrar expediente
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

/**
 * Reopens a case closed with a reason. The closure is kept in its history
 * with the reason of the reopening.
 */
export function CaseReopenDialog({
    module,
    activity,
    accident,
    onClose,
}: ClosureDialogProps) {
    return (
        <Dialog
            open={accident !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Reabrir expediente</DialogTitle>
                    <DialogDescription>
                        {accident && summary(accident)}
                    </DialogDescription>
                </DialogHeader>

                {accident && (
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
                                    value="reopen"
                                />
                                <input
                                    type="hidden"
                                    name="result[id]"
                                    value={accident.id}
                                />

                                <InputError message={errors['result.id']} />

                                {accident.closure && (
                                    <p className="rounded-lg border bg-muted/40 p-3 text-sm">
                                        Cerrado como{' '}
                                        <span className="font-medium">
                                            {accident.closure.reason_label}
                                        </span>{' '}
                                        el{' '}
                                        {formatCaseDate(accident.closure.date)}.
                                        El cierre queda en el historial del
                                        caso.
                                    </p>
                                )}

                                <Field>
                                    <FieldLabel htmlFor="reopen-details">
                                        Motivo de la reapertura
                                    </FieldLabel>
                                    <Textarea
                                        id="reopen-details"
                                        name="details"
                                        rows={3}
                                        required
                                        minLength={3}
                                        aria-invalid={
                                            !!errors.details || undefined
                                        }
                                    />
                                    <InputError message={errors.details} />
                                </Field>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button type="button" variant="ghost">
                                            Cancelar
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        Reabrir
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
