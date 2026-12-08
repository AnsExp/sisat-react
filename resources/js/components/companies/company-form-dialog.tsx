import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import CompanyController from '@/actions/App/Http/Controllers/CompanyController';
import CiiuCombobox from '@/components/ciiu-combobox';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Company } from '@/types';
import { Textarea } from '../ui/textarea';

type CompanyFormDialogProps = {
    company?: Company;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
    title?: string;
    description?: string;
};

/**
 * Dialog with the company form. It stores a new company and closes itself
 * once the server accepts the data.
 */
export default function CompanyFormDialog({
    open,
    company,
    onOpenChange,
    trigger,
    title = 'Nueva empresa',
    description = 'Registra los datos de la empresa.',
}: CompanyFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <Form
                    {...(company ? CompanyController.update.form(company.id) : CompanyController.store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="company-name">Nombre</Label>
                                <Input
                                    id="company-name"
                                    name="name"
                                    required
                                    autoFocus
                                    aria-invalid={!!errors.name || undefined}
                                    placeholder="Razón social"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company-ruc">RUC</Label>
                                <Input
                                    id="company-ruc"
                                    name="ruc"
                                    required
                                    inputMode="numeric"
                                    maxLength={13}
                                    aria-invalid={!!errors.ruc || undefined}
                                    placeholder="13 dígitos"
                                />
                                <InputError message={errors.ruc} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company-ciiu">
                                    Actividad económica (CIIU)
                                </Label>
                                <Input
                                    id="company-ciiu"
                                    name="ciiu[code]"
                                    required
                                    // inputMode="numeric"
                                    maxLength={13}
                                    aria-invalid={!!errors.ciiu_id || undefined}
                                    placeholder="A0111.11"
                                />
                                {/* <CiiuCombobox
                                    invalid={!!errors.ciiu_id}
                                /> */}
                                <InputError message={errors.ciiu_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company-email">
                                    Correo electrónico
                                </Label>
                                <Input
                                    id="company-email"
                                    name="email"
                                    type="email"
                                    aria-invalid={!!errors.email || undefined}
                                    placeholder="contacto@empresa.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company-address">
                                    Dirección
                                </Label>
                                <Textarea
                                    id="company-address"
                                    name="address"
                                    rows={5}
                                    placeholder='Avenida Siempre Viva'
                                    aria-invalid={!!errors.address || undefined}
                                ></Textarea>
                                <InputError message={errors.address} />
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
