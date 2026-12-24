import { Form } from '@inertiajs/react';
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
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { MedicalKit } from '@/types';

const suggestedUnits = [
    'Tableta',
    'Cápsula',
    'Ampolla',
    'Frasco',
    'Sobre',
    'Tubo',
    'Unidad',
];

type MedicalKitFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Medication to edit; a new one when it is null. */
    kit: MedicalKit | null;
};

/**
 * Registers or edits a medication. The stock is only asked when it is new:
 * later it changes with movements.
 */
export default function MedicalKitFormDialog({
    open,
    onOpenChange,
    kit,
}: MedicalKitFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {kit ? 'Editar medicamento' : 'Nuevo medicamento'}
                    </DialogTitle>
                    <DialogDescription>
                        {kit
                            ? 'El stock no se edita aquí: para corregirlo usa “Ajustar”.'
                            : 'Cada presentación se registra por separado y lleva su propio stock.'}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...(kit
                        ? MedicalKitController.update.form(kit.id)
                        : MedicalKitController.store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="kit-medication">
                                    Medicamento
                                </FieldLabel>
                                <Input
                                    id="kit-medication"
                                    name="medication"
                                    required
                                    autoFocus
                                    maxLength={255}
                                    defaultValue={kit?.medication}
                                    placeholder="Paracetamol"
                                    aria-invalid={
                                        !!errors.medication || undefined
                                    }
                                />
                                <InputError message={errors.medication} />
                            </Field>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field>
                                    <FieldLabel htmlFor="kit-presentation">
                                        Presentación
                                    </FieldLabel>
                                    <Input
                                        id="kit-presentation"
                                        name="presentation"
                                        required
                                        maxLength={255}
                                        defaultValue={kit?.presentation}
                                        placeholder="500 mg"
                                        aria-invalid={
                                            !!errors.presentation || undefined
                                        }
                                    />
                                    <InputError message={errors.presentation} />
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="kit-unit">
                                        Unidad
                                    </FieldLabel>
                                    <Input
                                        id="kit-unit"
                                        name="unit"
                                        required
                                        maxLength={50}
                                        list="kit-units"
                                        defaultValue={kit?.unit}
                                        placeholder="Tableta"
                                        aria-invalid={
                                            !!errors.unit || undefined
                                        }
                                    />
                                    <datalist id="kit-units">
                                        {suggestedUnits.map((unit) => (
                                            <option key={unit} value={unit} />
                                        ))}
                                    </datalist>
                                    <InputError message={errors.unit} />
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="kit-min-stock">
                                        Stock mínimo
                                    </FieldLabel>
                                    <Input
                                        id="kit-min-stock"
                                        name="min_stock"
                                        type="number"
                                        min={0}
                                        required
                                        defaultValue={kit?.min_stock ?? 1}
                                        aria-invalid={
                                            !!errors.min_stock || undefined
                                        }
                                    />
                                    <FieldDescription>
                                        Avisa al llegar a esta cantidad.
                                    </FieldDescription>
                                    <InputError message={errors.min_stock} />
                                </Field>
                                {!kit && (
                                    <Field>
                                        <FieldLabel htmlFor="kit-stock">
                                            Stock inicial
                                        </FieldLabel>
                                        <Input
                                            id="kit-stock"
                                            name="stock"
                                            type="number"
                                            min={0}
                                            defaultValue={0}
                                            aria-invalid={
                                                !!errors.stock || undefined
                                            }
                                        />
                                        <FieldDescription>
                                            Será el primer ingreso del kardex.
                                        </FieldDescription>
                                        <InputError message={errors.stock} />
                                    </Field>
                                )}
                            </div>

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
