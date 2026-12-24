import { Form, router } from '@inertiajs/react';
import { ChangeEvent, useState, type ReactNode } from 'react';
import DatePicker from '@/components/date-picker';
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
import { CIIU, Company } from '@/types';
import { Textarea } from '@/components/ui/textarea';
import { Field, FieldLabel } from '@/components/ui/field';
import { Card } from '../ui/card';
import { X } from 'lucide-react';
import CompanyController from '@/actions/App/Http/Controllers/CompanyController';
import type { RouteFormDefinition } from '@/wayfinder';

type CompanyFormDialogProps = {
    company?: Company;
    /**
     * Wayfinder form definition where the data is sent. By default it
     * updates the given company, or creates one when there is none.
     */
    form?: RouteFormDefinition<'post'>;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
    title?: string;
    description?: string;
};

/**
 * Dialog with the company form. Without a company it creates one; with a
 * company it updates it, unless another form route is given (the info page
 * updates the current company). It closes itself once the server accepts
 * the data.
 */
export default function CompanyFormDialog({
    open,
    company,
    form,
    onOpenChange,
    trigger,
    title = 'Nueva empresa',
    description = 'Registra los datos de la empresa.',
}: CompanyFormDialogProps) {
    const [ciius, setCiius] = useState<CIIU[]>([]);
    const [ciiuSelected, setCiiuSelected] = useState<CIIU | undefined>(
        company?.ciiu,
    );

    const handleSelectCiiu = (ciiu: CIIU) => {
        setCiius([]);
        setCiiuSelected(ciiu);
    };

    const handleChangeInputCiiu = (
        e: ChangeEvent<HTMLInputElement, HTMLInputElement>,
    ) => {
        router.reload({
            data: { code: e.target.value },
            only: ['ciius'],
            onSuccess: (res) => setCiius(res.props.ciius as CIIU[]),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <Form
                    {...(form ??
                        (company
                            ? CompanyController.update.form(company.slug)
                            : CompanyController.store.form()))}
                    options={{ preserveScroll: true }}
                    resetOnSuccess={!company}
                    onSuccess={() => {
                        if (!company) {
                            setCiiuSelected(undefined);
                        }

                        onOpenChange(false);
                    }}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                {ciiuSelected && (
                                    <Card className="h-auto w-full flex-col items-start gap-1 rounded-lg p-2.5 text-left font-normal whitespace-normal hover:bg-accent">
                                        <div className="flex w-full items-center justify-between gap-2">
                                            <span className="font-mono text-xs font-semibold text-primary">
                                                {ciiuSelected.code}
                                            </span>

                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    setCiiuSelected(undefined)
                                                }
                                                aria-label="Quitar selección"
                                                className="h-6 w-6 shrink-0 rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                            >
                                                <X className="h-3.5 w-3.5" />
                                            </Button>
                                        </div>

                                        {ciiuSelected.description && (
                                            <span className="line-clamp-2 text-xs leading-snug text-muted-foreground">
                                                {ciiuSelected.description}
                                            </span>
                                        )}

                                        <input
                                            name="ciiu[code]"
                                            value={ciiuSelected.code}
                                            type="hidden"
                                        />
                                    </Card>
                                )}
                                {!ciiuSelected && (
                                    <>
                                        <Input
                                            placeholder="A0111.11"
                                            onChange={handleChangeInputCiiu}
                                        />
                                        <InputError
                                            message={errors['ciiu.code']}
                                        />
                                        <div className="no-scrollbar -mx-2 max-h-[50vh] overflow-y-auto px-2">
                                            <ul
                                                role="listbox"
                                                className="flex flex-col gap-1.5"
                                            >
                                                {ciius.map((ciiu) => (
                                                    <li
                                                        key={ciiu.id}
                                                        role="option"
                                                    >
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            onClick={() =>
                                                                handleSelectCiiu(
                                                                    ciiu,
                                                                )
                                                            }
                                                            className="h-auto w-full flex-col items-start gap-1 rounded-lg p-2.5 text-left font-normal whitespace-normal hover:bg-accent"
                                                        >
                                                            <span className="font-mono text-xs font-semibold text-primary">
                                                                {ciiu.code}
                                                            </span>

                                                            {ciiu.description && (
                                                                <span className="line-clamp-2 text-xs leading-snug text-muted-foreground">
                                                                    {
                                                                        ciiu.description
                                                                    }
                                                                </span>
                                                            )}
                                                        </Button>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    </>
                                )}
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="company-name">
                                    Nombre
                                </FieldLabel>
                                <Input
                                    id="company-name"
                                    name="name"
                                    required
                                    autoFocus
                                    defaultValue={company?.name ?? ''}
                                    aria-invalid={!!errors.name || undefined}
                                    placeholder="Razón social"
                                />
                                <InputError message={errors.name} />
                            </Field>

                            <div className="grid gap-2">
                                <Label htmlFor="company-ruc">RUC</Label>
                                <Input
                                    id="company-ruc"
                                    name="ruc"
                                    required
                                    inputMode="numeric"
                                    maxLength={13}
                                    defaultValue={company?.ruc ?? ''}
                                    aria-invalid={!!errors.ruc || undefined}
                                    placeholder="13 dígitos"
                                />
                                <InputError message={errors.ruc} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company-email">
                                    Correo electrónico
                                </Label>
                                <Input
                                    id="company-email"
                                    name="email"
                                    type="email"
                                    defaultValue={company?.email ?? ''}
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
                                    defaultValue={company?.address ?? ''}
                                    placeholder="Avenida Siempre Viva"
                                    aria-invalid={!!errors.address || undefined}
                                ></Textarea>
                                <InputError message={errors.address} />
                            </div>

                            <fieldset className="grid gap-4 rounded-lg border p-4">
                                <legend className="px-1 text-sm font-medium">
                                    Representante legal
                                </legend>

                                <Field>
                                    <FieldLabel htmlFor="ceo-full-name">
                                        Nombre completo
                                    </FieldLabel>
                                    <Input
                                        id="ceo-full-name"
                                        name="ceo[full_name]"
                                        required
                                        defaultValue={
                                            company?.ceo?.full_name ?? ''
                                        }
                                        aria-invalid={
                                            !!errors['ceo.full_name'] ||
                                            undefined
                                        }
                                        placeholder="Nombres y apellidos"
                                    />
                                    <InputError
                                        message={errors['ceo.full_name']}
                                    />
                                </Field>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field>
                                        <FieldLabel htmlFor="ceo-id-card">
                                            Cédula
                                        </FieldLabel>
                                        <Input
                                            id="ceo-id-card"
                                            name="ceo[id_card]"
                                            required
                                            inputMode="numeric"
                                            maxLength={10}
                                            defaultValue={
                                                company?.ceo?.id_card ?? ''
                                            }
                                            aria-invalid={
                                                !!errors['ceo.id_card'] ||
                                                undefined
                                            }
                                            placeholder="10 dígitos"
                                        />
                                        <InputError
                                            message={errors['ceo.id_card']}
                                        />
                                    </Field>
                                    <Field>
                                        <FieldLabel htmlFor="ceo-position">
                                            Cargo
                                        </FieldLabel>
                                        <Input
                                            id="ceo-position"
                                            name="ceo[position]"
                                            required
                                            defaultValue={
                                                company?.ceo?.position ??
                                                'Gerente general'
                                            }
                                            aria-invalid={
                                                !!errors['ceo.position'] ||
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors['ceo.position']}
                                        />
                                    </Field>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field>
                                        <FieldLabel htmlFor="ceo-email">
                                            Correo (opcional)
                                        </FieldLabel>
                                        <Input
                                            id="ceo-email"
                                            name="ceo[email]"
                                            type="email"
                                            defaultValue={
                                                company?.ceo?.email ?? ''
                                            }
                                            aria-invalid={
                                                !!errors['ceo.email'] ||
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors['ceo.email']}
                                        />
                                    </Field>
                                    <Field>
                                        <FieldLabel htmlFor="ceo-phone">
                                            Teléfono (opcional)
                                        </FieldLabel>
                                        <Input
                                            id="ceo-phone"
                                            name="ceo[phone]"
                                            type="tel"
                                            maxLength={20}
                                            defaultValue={
                                                company?.ceo?.phone ?? ''
                                            }
                                            aria-invalid={
                                                !!errors['ceo.phone'] ||
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors['ceo.phone']}
                                        />
                                    </Field>
                                </div>

                                <Field>
                                    <FieldLabel htmlFor="ceo-appointed-at">
                                        Fecha de nombramiento (opcional)
                                    </FieldLabel>
                                    <DatePicker
                                        id="ceo-appointed-at"
                                        name="ceo[appointed_at]"
                                        defaultValue={
                                            company?.ceo?.appointed_at ?? ''
                                        }
                                        aria-invalid={
                                            !!errors['ceo.appointed_at'] ||
                                            undefined
                                        }
                                    />
                                    <InputError
                                        message={errors['ceo.appointed_at']}
                                    />
                                </Field>
                            </fieldset>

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
