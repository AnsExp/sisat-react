import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Form } from '@inertiajs/react';
import { CalendarClock } from 'lucide-react';
import DatePicker from '@/components/date-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { ChecklistItem } from './types';

/** Days ahead from which a replacement is marked as close. */
const CLOSE_DAYS = 30;

/** Deliveries listed in the dialog. */
const DELIVERIES_SHOWN = 5;

const dateFormatter = new Intl.DateTimeFormat('es', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

/** Formats a Y-m-d date without moving it to another day by the time zone. */
function formatDate(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00`));
}

/** Today as YYYY-MM-DD in the user's time zone. */
function today(): string {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 10);
}

/** Whole days from today to a Y-m-d date; negative when it has passed. */
function daysUntil(date: string): number {
    return Math.round(
        (new Date(`${date}T00:00:00`).getTime() -
            new Date(`${today()}T00:00:00`).getTime()) /
            86_400_000,
    );
}

/**
 * Cell of the "Reposición" column: when the PPE is due again, coloured by
 * how close it is. Opens the replacement dialog.
 */
export function PpeReplacementCell({
    item,
    onOpen,
}: {
    item: ChecklistItem;
    onOpen: (item: ChecklistItem) => void;
}) {
    const canRecord = useCanRecordActivity();
    const replacement = item.replacement;
    let label = canRecord ? 'Definir' : 'Sin definir';
    let tone = 'text-muted-foreground';

    if (replacement?.months && !replacement.last_delivery) {
        label = `Cada ${replacement.months} m · sin entrega`;
    } else if (replacement?.due) {
        const days = daysUntil(replacement.due);
        label =
            days < 0
                ? `Vencida ${formatDate(replacement.due)}`
                : `Vence ${formatDate(replacement.due)}`;
        tone =
            days < 0
                ? 'text-destructive'
                : days <= CLOSE_DAYS
                  ? 'text-warning'
                  : 'text-foreground';
    } else if (replacement?.last_delivery) {
        label = 'No se repone';
    }

    return (
        <Button
            variant="ghost"
            size="sm"
            className={cn('whitespace-nowrap tabular-nums', tone)}
            onClick={() => onOpen(item)}
            title={`Reposición de ${item.name}`}
        >
            <CalendarClock />
            {label}
        </Button>
    );
}

/**
 * Useful life of a PPE and its deliveries. The replacement is due that
 * many months after the last delivery; until one is registered, the day
 * the "delivered" step was checked counts as the first.
 */
export function PpeReplacementDialog({
    module,
    activity,
    item,
    onClose,
}: {
    module: SisatModule;
    activity: SisatActivity;
    item: ChecklistItem | null;
    onClose: () => void;
}) {
    const canRecord = useCanRecordActivity();
    const replacement = item?.replacement;
    const action = sisat.result({ module, activity });
    const deliveries = replacement?.deliveries ?? [];

    return (
        <Dialog
            open={item !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Reposición de {item?.name}</DialogTitle>
                    <DialogDescription>
                        {replacement?.due
                            ? `Próxima entrega: ${formatDate(replacement.due)}.`
                            : !canRecord
                              ? 'Sin próxima entrega definida.'
                              : 'Define cada cuántos meses se entrega de nuevo y registra las entregas.'}
                    </DialogDescription>
                </DialogHeader>

                {canRecord && (
                    <>
                        <Form
                            action={action}
                            options={{ preserveScroll: true }}
                            className="grid gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="step"
                                        value="replacement"
                                    />
                                    <input
                                        type="hidden"
                                        name="result[id]"
                                        value={item?.id}
                                    />
                                    <Field>
                                        <FieldLabel htmlFor="ppe-replacement-months">
                                            Vida útil (meses)
                                        </FieldLabel>
                                        <div className="flex gap-2">
                                            <Input
                                                key={`${item?.id}-${replacement?.months}`}
                                                id="ppe-replacement-months"
                                                name="replacement_months"
                                                type="number"
                                                min={1}
                                                max={120}
                                                defaultValue={
                                                    replacement?.months ?? ''
                                                }
                                                placeholder="No se repone"
                                                aria-invalid={
                                                    !!errors.replacement_months ||
                                                    undefined
                                                }
                                            />
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                disabled={processing}
                                            >
                                                {processing && <Spinner />}
                                                Guardar
                                            </Button>
                                        </div>
                                        <FieldDescription>
                                            Vacío si este ítem no se repone.
                                        </FieldDescription>
                                        <InputError
                                            message={errors.replacement_months}
                                        />
                                    </Field>
                                </>
                            )}
                        </Form>

                        <Separator />

                        <Form
                            action={action}
                            options={{ preserveScroll: true }}
                            className="grid gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="step"
                                        value="deliver"
                                    />
                                    <input
                                        type="hidden"
                                        name="result[id]"
                                        value={item?.id}
                                    />
                                    <Field>
                                        <FieldLabel htmlFor="ppe-delivery-date">
                                            Registrar entrega
                                        </FieldLabel>
                                        <div className="flex gap-2">
                                            <DatePicker
                                                id="ppe-delivery-date"
                                                name="date"
                                                required
                                                defaultValue={today()}
                                                max={today()}
                                                aria-invalid={
                                                    !!errors.date || undefined
                                                }
                                            />
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                {processing && <Spinner />}
                                                Registrar
                                            </Button>
                                        </div>
                                        <InputError message={errors.date} />
                                    </Field>
                                </>
                            )}
                        </Form>
                    </>
                )}

                <div className="grid gap-1 text-sm">
                    <p className="font-medium">Entregas</p>
                    {deliveries.length === 0 ? (
                        <p className="text-muted-foreground">
                            {replacement?.last_delivery
                                ? `Ninguna registrada. Cuenta como entregado el ${formatDate(replacement.last_delivery)}, día en que se marcó «Entregado a expuestos».`
                                : 'Ninguna registrada.'}
                        </p>
                    ) : (
                        <ul className="text-muted-foreground tabular-nums">
                            {deliveries
                                .slice(0, DELIVERIES_SHOWN)
                                .map((date, index) => (
                                    <li key={`${date}-${index}`}>
                                        {formatDate(date)}
                                    </li>
                                ))}
                            {deliveries.length > DELIVERIES_SHOWN && (
                                <li>
                                    y {deliveries.length - DELIVERIES_SHOWN} más
                                </li>
                            )}
                        </ul>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}
