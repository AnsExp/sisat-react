import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Form } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { useState } from 'react';
import DatePicker from '@/components/date-picker';
import InputError from '@/components/input-error';
import {
    formatCaseDate,
    formatReachedAt,
    today,
} from '@/components/sisat/case-board/format';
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
import { Textarea } from '@/components/ui/textarea';
import { document } from '@/routes';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import { lastDay, longMonth } from './format';
import type {
    ScheduleItem,
    ScheduleMonth,
    ScheduleOption,
    Verification,
} from './types';

type VerificationDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    outcomes: ScheduleOption[];
    /** Item and month being opened; null closes the dialog. */
    item: ScheduleItem | null;
    month: ScheduleMonth | null;
    onClose: () => void;
};

/**
 * Verification of an item in a month: registers it, or shows it and allows
 * to remove it when it is already registered.
 */
export default function VerificationDialog({
    module,
    activity,
    outcomes,
    item,
    month,
    onClose,
}: VerificationDialogProps) {
    const formProps = { module, activity, onClose };

    return (
        <Dialog
            open={item !== null && month !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{item?.name}</DialogTitle>
                    <DialogDescription>
                        {month && `Verificación de ${longMonth(month.month)}`}
                    </DialogDescription>
                </DialogHeader>

                {item &&
                    month &&
                    (month.verification ? (
                        <VerificationDetails
                            {...formProps}
                            itemId={item.id}
                            month={month.month}
                            verification={month.verification}
                        />
                    ) : (
                        <VerificationForm
                            {...formProps}
                            itemId={item.id}
                            month={month.month}
                            outcomes={outcomes}
                        />
                    ))}
            </DialogContent>
        </Dialog>
    );
}

type VerificationFormProps = {
    module: SisatModule;
    activity: SisatActivity;
    itemId: number;
    /** YYYY-MM */
    month: string;
    onClose: () => void;
};

function VerificationForm({
    module,
    activity,
    itemId,
    month,
    outcomes,
    onClose,
}: VerificationFormProps & { outcomes: ScheduleOption[] }) {
    const [outcome, setOutcome] = useState('');
    const lastDate = lastDay(month);

    return (
        <Form
            action={sisat.result({ module, activity })}
            transform={(data) => ({
                ...data,
                step: 'verify',
                result: { id: itemId },
                month,
            })}
            options={{ preserveScroll: true }}
            onSuccess={onClose}
            className="grid gap-4"
        >
            {({ processing, errors }) => (
                <>
                    <InputError message={errors['result.id']} />
                    <InputError message={errors.month} />

                    <Field>
                        <FieldLabel htmlFor="verification-date">
                            Fecha de ejecución
                        </FieldLabel>
                        <DatePicker
                            id="verification-date"
                            name="date"
                            required
                            min={`${month}-01`}
                            max={today()}
                            defaultValue={
                                lastDate < today() ? lastDate : today()
                            }
                            aria-invalid={!!errors.date || undefined}
                        />
                        <InputError message={errors.date} />
                    </Field>

                    <Field>
                        <FieldLabel htmlFor="verification-outcome">
                            Resultado
                        </FieldLabel>
                        <Select
                            name="outcome"
                            required
                            value={outcome}
                            onValueChange={setOutcome}
                        >
                            <SelectTrigger
                                id="verification-outcome"
                                className="w-full"
                                aria-invalid={!!errors.outcome || undefined}
                            >
                                <SelectValue placeholder="Selecciona" />
                            </SelectTrigger>
                            <SelectContent>
                                {outcomes.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.outcome} />
                    </Field>

                    {outcome === 'nonconforming' && (
                        <Field>
                            <FieldLabel htmlFor="verification-findings">
                                No conformidades detectadas
                            </FieldLabel>
                            <Textarea
                                id="verification-findings"
                                name="findings"
                                rows={3}
                                required
                                maxLength={2000}
                                placeholder="Hallazgo, responsable y plazo de corrección"
                                aria-invalid={!!errors.findings || undefined}
                            />
                            <InputError message={errors.findings} />
                        </Field>
                    )}

                    <Field>
                        <FieldLabel htmlFor="verification-document">
                            Evidencia (PDF, opcional)
                        </FieldLabel>
                        <Input
                            id="verification-document"
                            name="document"
                            type="file"
                            accept="application/pdf"
                            aria-invalid={!!errors.document || undefined}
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
    );
}

function VerificationDetails({
    module,
    activity,
    itemId,
    month,
    verification,
    onClose,
}: VerificationFormProps & { verification: Verification }) {
    const canRecord = useCanRecordActivity();
    const [isConfirming, setIsConfirming] = useState(false);

    return (
        <Form
            action={sisat.result({ module, activity })}
            transform={() => ({
                step: 'unverify',
                result: { id: itemId },
                month,
            })}
            options={{ preserveScroll: true }}
            onSuccess={onClose}
            className="grid gap-4"
        >
            {({ processing, errors }) => (
                <>
                    <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                        <dt className="text-muted-foreground">
                            Fecha de ejecución
                        </dt>
                        <dd>{formatCaseDate(verification.date)}</dd>
                        <dt className="text-muted-foreground">Resultado</dt>
                        <dd>{verification.outcome_label}</dd>
                        {verification.findings && (
                            <>
                                <dt className="text-muted-foreground">
                                    No conformidades
                                </dt>
                                <dd className="break-words whitespace-pre-line">
                                    {verification.findings}
                                </dd>
                            </>
                        )}
                        <dt className="text-muted-foreground">Evidencia</dt>
                        <dd className="min-w-0">
                            {verification.document ? (
                                <a
                                    href={document(verification.document).url}
                                    className="inline-flex max-w-full items-center gap-1 underline underline-offset-4"
                                >
                                    <FileText className="size-4 shrink-0" />
                                    <span className="truncate">
                                        {verification.document.filename}
                                    </span>
                                </a>
                            ) : (
                                'Sin evidencia'
                            )}
                        </dd>
                        <dt className="text-muted-foreground">Registrada</dt>
                        <dd>{formatReachedAt(verification.registered_at)}</dd>
                    </dl>

                    {isConfirming && (
                        <p className="text-sm text-destructive">
                            El mes volverá a quedar pendiente y se perderá esta
                            verificación.
                        </p>
                    )}
                    <InputError message={errors['result.id'] ?? errors.month} />

                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="ghost">
                                Cerrar
                            </Button>
                        </DialogClose>
                        {canRecord &&
                            (isConfirming ? (
                                <Button
                                    key="confirm"
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Confirmar eliminación
                                </Button>
                            ) : (
                                <Button
                                    key="ask"
                                    type="button"
                                    variant="outline"
                                    onClick={() => setIsConfirming(true)}
                                >
                                    Eliminar verificación
                                </Button>
                            ))}
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
