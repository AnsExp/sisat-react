import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import RiskMatrixController from '@/actions/App/Http/Controllers/RiskMatrixController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { RiskMatrix } from '@/types';

type MatrixFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Version to edit; without one, the dialog creates a new version. */
    matrix?: RiskMatrix;
    /** Whether there is a previous version whose hazards can be copied. */
    canCopyHazards?: boolean;
    trigger?: ReactNode;
};

/**
 * Creates a version of the risk matrix of the company, or changes the data
 * of the latest one: version, date of the evaluation, date of the next
 * review and notes.
 */
export default function MatrixFormDialog({
    open,
    onOpenChange,
    matrix,
    canCopyHazards = false,
    trigger,
}: MatrixFormDialogProps) {
    const form = matrix
        ? RiskMatrixController.update.form(matrix.id)
        : RiskMatrixController.store.form();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {matrix ? 'Datos de la matriz' : 'Nueva versión'}
                    </DialogTitle>
                    <DialogDescription>
                        {matrix
                            ? `Versión ${matrix.version} de la matriz de riesgos.`
                            : 'Cada evaluación de riesgos es una versión; las anteriores se conservan sin cambios.'}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <Field>
                                    <FieldLabel htmlFor="matrix-version">
                                        Versión
                                    </FieldLabel>
                                    <Input
                                        id="matrix-version"
                                        name="version"
                                        required
                                        maxLength={20}
                                        placeholder="p. ej. 2.0"
                                        defaultValue={matrix?.version}
                                        aria-invalid={
                                            !!errors.version || undefined
                                        }
                                    />
                                    <InputError message={errors.version} />
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="matrix-evaluated-on">
                                        Evaluada el
                                    </FieldLabel>
                                    <Input
                                        id="matrix-evaluated-on"
                                        name="evaluated_on"
                                        type="date"
                                        required
                                        defaultValue={matrix?.evaluated_on}
                                        aria-invalid={
                                            !!errors.evaluated_on || undefined
                                        }
                                    />
                                    <InputError message={errors.evaluated_on} />
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="matrix-review-on">
                                        Revisión
                                    </FieldLabel>
                                    <Input
                                        id="matrix-review-on"
                                        name="review_on"
                                        type="date"
                                        defaultValue={matrix?.review_on ?? ''}
                                        aria-invalid={
                                            !!errors.review_on || undefined
                                        }
                                    />
                                    <InputError message={errors.review_on} />
                                </Field>
                            </div>

                            <Field>
                                <FieldLabel htmlFor="matrix-notes">
                                    Notas (opcional)
                                </FieldLabel>
                                <Textarea
                                    id="matrix-notes"
                                    name="notes"
                                    rows={3}
                                    maxLength={2000}
                                    defaultValue={matrix?.notes ?? ''}
                                />
                                <InputError message={errors.notes} />
                            </Field>

                            {!matrix && canCopyHazards && (
                                <Field orientation="horizontal">
                                    <Checkbox
                                        id="matrix-copy-hazards"
                                        name="copy_hazards"
                                        value="1"
                                        defaultChecked
                                    />
                                    <div className="grid gap-1">
                                        <Label htmlFor="matrix-copy-hazards">
                                            Copiar los peligros de la versión
                                            vigente
                                        </Label>
                                        <FieldDescription>
                                            Para reevaluarlos en la nueva
                                            versión.
                                        </FieldDescription>
                                    </div>
                                </Field>
                            )}

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancelar
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {matrix ? 'Guardar' : 'Crear versión'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
