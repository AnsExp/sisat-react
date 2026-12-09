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
import type { RouteFormDefinition } from '@/wayfinder';

type NameFormDialogProps = {
    /** Wayfinder form definition the name is submitted to. */
    form: RouteFormDefinition<'post'>;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
    title: string;
    description: string;
    label: string;
    placeholder?: string;
    /** Current name, when the dialog edits an existing record. */
    defaultName?: string;
};

/**
 * Dialog with a single name field, used to create and rename workspaces and
 * positions.
 * It closes itself once the server accepts the name.
 */
export default function NameFormDialog({
    form,
    open,
    onOpenChange,
    trigger,
    title,
    description,
    label,
    placeholder,
    defaultName = '',
}: NameFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="name-form-name">
                                    {label}
                                </FieldLabel>
                                <Input
                                    id="name-form-name"
                                    name="name"
                                    required
                                    autoFocus
                                    maxLength={255}
                                    defaultValue={defaultName}
                                    placeholder={placeholder}
                                    aria-invalid={!!errors.name || undefined}
                                />
                                <InputError message={errors.name} />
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
