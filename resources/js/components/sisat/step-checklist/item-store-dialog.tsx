import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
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
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';

type ItemStoreDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    fieldLabel: string;
    placeholder?: string;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
};

/**
 * Adds an item to the checklist, without steps checked. The server rejects
 * a name that is already listed.
 */
export default function ItemStoreDialog({
    module,
    activity,
    open,
    onOpenChange,
    title,
    fieldLabel,
    placeholder,
    trigger,
}: ItemStoreDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        Se agrega a la lista sin pasos marcados.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({ module, activity })}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <input type="hidden" name="step" value="store" />
                            <Field>
                                <FieldLabel htmlFor="checklist-item-name">
                                    {fieldLabel}
                                </FieldLabel>
                                <Input
                                    id="checklist-item-name"
                                    name="name"
                                    required
                                    maxLength={120}
                                    placeholder={placeholder}
                                    aria-invalid={!!errors.name || undefined}
                                />
                                <InputError message={errors.name} />
                            </Field>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="ghost">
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
