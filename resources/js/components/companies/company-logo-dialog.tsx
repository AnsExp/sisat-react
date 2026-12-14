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
import infoRoutes from '@/routes/info';

type CompanyLogoDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Dialog that uploads the logo of the current company. It closes itself
 * once the server accepts the image.
 */
export default function CompanyLogoDialog({
    open,
    onOpenChange,
}: CompanyLogoDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Logo de la empresa</DialogTitle>
                    <DialogDescription>
                        Este logo se usará en los documentos oficiales. JPG, PNG
                        o WebP de hasta 2 MB.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...infoRoutes.logo.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="company-logo">
                                    Imagen
                                </FieldLabel>
                                <Input
                                    id="company-logo"
                                    name="logo"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    required
                                    aria-invalid={!!errors.logo || undefined}
                                />
                                <InputError message={errors.logo} />
                            </Field>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Subir
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
