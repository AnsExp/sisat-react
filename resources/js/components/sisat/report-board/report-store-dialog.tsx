import { Form } from '@inertiajs/react';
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
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';

type ReportStoreDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    suggestions: string[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Called once the report was added. */
    onStored: () => void;
};

/** Adds the report of a period, without sections yet. */
export default function ReportStoreDialog({
    module,
    activity,
    suggestions,
    open,
    onOpenChange,
    onStored,
}: ReportStoreDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Agregar período</DialogTitle>
                    <DialogDescription>
                        Escribe el período o elige una sugerencia.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({ module, activity })}
                    transform={(data) => ({ ...data, step: 'store' })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        onStored();
                        onOpenChange(false);
                    }}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="report-period">
                                    Período
                                </FieldLabel>
                                <Input
                                    id="report-period"
                                    name="period"
                                    required
                                    maxLength={80}
                                    list="report-suggestions"
                                    placeholder={
                                        suggestions[0] &&
                                        `Ej.: ${suggestions[0]}`
                                    }
                                    aria-invalid={!!errors.period || undefined}
                                />
                                <datalist id="report-suggestions">
                                    {suggestions.map((suggestion) => (
                                        <option
                                            key={suggestion}
                                            value={suggestion}
                                        />
                                    ))}
                                </datalist>
                                <InputError message={errors.period} />
                            </Field>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="ghost">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Agregar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
