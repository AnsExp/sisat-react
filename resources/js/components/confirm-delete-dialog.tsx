import { Form } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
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
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { RouteFormDefinition } from '@/wayfinder';

type ConfirmDeleteDialogProps = {
    /** Wayfinder form definition of the delete route. */
    form: RouteFormDefinition<'post'>;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    /** Extra fields sent with the request, e.g. hidden inputs. */
    children?: ReactNode;
};

/**
 * Asks for confirmation before sending a delete request. Errors returned by
 * the server (e.g. the record is still in use) are shown in the dialog.
 */
export default function ConfirmDeleteDialog({
    form,
    open,
    onOpenChange,
    title,
    description,
    children,
}: ConfirmDeleteDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <TriangleAlert className="size-5 text-destructive" />
                        {title}
                    </DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            {children}

                            {Object.values(errors).map((message) => (
                                <InputError key={message} message={message} />
                            ))}

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Eliminar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
