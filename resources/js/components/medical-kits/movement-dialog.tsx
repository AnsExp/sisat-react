import { Form } from '@inertiajs/react';
import { useState } from 'react';
import MedicalKitController from '@/actions/App/Http/Controllers/MedicalKitController';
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
import type { MedicalKit, MedicalKitMovementType } from '@/types';

const texts: Record<
    MedicalKitMovementType,
    {
        title: string;
        quantity: string;
        notes: string;
        placeholder: string;
        /** Stock after the movement, given the current one and the quantity. */
        result: (stock: number, quantity: number) => number;
    }
> = {
    income: {
        title: 'Registrar ingreso',
        quantity: 'Cantidad que ingresa',
        notes: 'Notas (opcional)',
        placeholder: 'Compra, factura, proveedor…',
        result: (stock, quantity) => stock + quantity,
    },
    discharge: {
        title: 'Registrar salida',
        quantity: 'Cantidad que sale',
        notes: 'Motivo',
        placeholder: 'Entrega, caducidad, daño…',
        result: (stock, quantity) => stock - quantity,
    },
    adjustment: {
        title: 'Ajustar stock',
        quantity: 'Cantidad que hay en realidad',
        notes: 'Motivo',
        placeholder: 'Se anotó 70 y llegaron 60…',
        result: (_stock, quantity) => quantity,
    },
};

type MovementDialogProps = {
    kit: MedicalKit;
    type: MedicalKitMovementType;
    onClose: () => void;
};

/**
 * Registers an income, a discharge or an adjustment of a medication, and
 * shows the stock it leaves before saving.
 */
export default function MovementDialog({
    kit,
    type,
    onClose,
}: MovementDialogProps) {
    // An adjustment starts from the current stock, to correct it.
    const [quantity, setQuantity] = useState(
        type === 'adjustment' ? String(kit.stock) : '',
    );
    const text = texts[type];
    const result =
        quantity === '' ? null : text.result(kit.stock, Number(quantity));

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{text.title}</DialogTitle>
                    <DialogDescription>
                        {kit.medication} {kit.presentation} ({kit.unit}). Stock
                        actual: {kit.stock}.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...MedicalKitController.storeMovement.form(kit.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <input type="hidden" name="type" value={type} />
                            <Field>
                                <FieldLabel htmlFor="movement-quantity">
                                    {text.quantity}
                                </FieldLabel>
                                <Input
                                    id="movement-quantity"
                                    name="quantity"
                                    type="number"
                                    min={type === 'adjustment' ? 0 : 1}
                                    max={
                                        type === 'discharge'
                                            ? kit.stock
                                            : undefined
                                    }
                                    required
                                    autoFocus
                                    value={quantity}
                                    onFocus={(event) => event.target.select()}
                                    onChange={(event) =>
                                        setQuantity(event.target.value)
                                    }
                                    aria-invalid={
                                        !!errors.quantity || undefined
                                    }
                                />
                                <InputError message={errors.quantity} />
                                {result !== null && result >= 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        El stock quedará en{' '}
                                        <strong className="text-foreground tabular-nums">
                                            {result}
                                        </strong>
                                        {type === 'adjustment' &&
                                            result !== kit.stock &&
                                            ` (${result > kit.stock ? '+' : ''}${result - kit.stock} en el kardex)`}
                                        .
                                    </p>
                                )}
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="movement-notes">
                                    {text.notes}
                                </FieldLabel>
                                <Textarea
                                    id="movement-notes"
                                    name="notes"
                                    rows={2}
                                    maxLength={1000}
                                    required={type !== 'income'}
                                    placeholder={text.placeholder}
                                    aria-invalid={!!errors.notes || undefined}
                                />
                                <InputError message={errors.notes} />
                            </Field>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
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
