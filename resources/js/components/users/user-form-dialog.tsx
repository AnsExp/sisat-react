import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import UserController from '@/actions/App/Http/Controllers/UserController';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import UserCompanyRolesFields from '@/components/users/user-company-roles-fields';
import type { CompanyRoleOption, User } from '@/types';

type UserFormDialogProps = {
    /** User to edit. Without it the dialog creates a new one. */
    user?: User;
    /** Companies the user can be assigned to, by name. */
    companies: { id: number; name: string }[];
    /** Roles a user can have in a company. */
    roles: CompanyRoleOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
    title?: string;
    description?: string;
};

/**
 * Dialog with the user form. Without a user it creates one; with a user it
 * updates it, and an empty password keeps the current one. It closes itself
 * once the server accepts the data.
 */
export default function UserFormDialog({
    user,
    companies,
    roles,
    open,
    onOpenChange,
    trigger,
    title = 'Nuevo usuario',
    description = 'Registra los datos de acceso del usuario.',
}: UserFormDialogProps) {
    const [isSuperAdmin, setIsSuperAdmin] = useState(!!user?.is_super_admin);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <Form
                    {...(user
                        ? UserController.update.form(user.email)
                        : UserController.store.form())}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="user-name">
                                    Nombre
                                </FieldLabel>
                                <Input
                                    id="user-name"
                                    name="name"
                                    required
                                    autoFocus
                                    autoComplete="off"
                                    defaultValue={user?.name ?? ''}
                                    aria-invalid={!!errors.name || undefined}
                                />
                                <InputError message={errors.name} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="user-email">
                                    Correo electrónico
                                </FieldLabel>
                                <Input
                                    id="user-email"
                                    name="email"
                                    type="email"
                                    required
                                    autoComplete="off"
                                    placeholder="nombre@empresa.com"
                                    defaultValue={user?.email ?? ''}
                                    aria-invalid={!!errors.email || undefined}
                                />
                                <InputError message={errors.email} />
                            </Field>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field>
                                    <FieldLabel htmlFor="user-password">
                                        Contraseña
                                    </FieldLabel>
                                    <PasswordInput
                                        id="user-password"
                                        name="password"
                                        required={!user}
                                        autoComplete="new-password"
                                        aria-invalid={
                                            !!errors.password || undefined
                                        }
                                    />
                                    <InputError message={errors.password} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="user-password-confirmation">
                                        Confirmar contraseña
                                    </FieldLabel>
                                    <PasswordInput
                                        id="user-password-confirmation"
                                        name="password_confirmation"
                                        required={!user}
                                        autoComplete="new-password"
                                    />
                                </Field>
                            </div>
                            {user && (
                                <FieldDescription>
                                    Deja la contraseña en blanco para conservar
                                    la actual.
                                </FieldDescription>
                            )}

                            <Field orientation="horizontal">
                                <Checkbox
                                    id="user-is-super-admin"
                                    name="is_super_admin"
                                    value="1"
                                    checked={isSuperAdmin}
                                    onCheckedChange={(checked) =>
                                        setIsSuperAdmin(checked === true)
                                    }
                                />
                                <FieldLabel htmlFor="user-is-super-admin">
                                    Super administrador (acceso a todas las
                                    empresas y a los usuarios)
                                </FieldLabel>
                            </Field>
                            <InputError message={errors.is_super_admin} />

                            {isSuperAdmin ? (
                                <p className="text-sm text-muted-foreground">
                                    Un super administrador accede a todas las
                                    empresas, así que no lleva roles por
                                    empresa.
                                </p>
                            ) : (
                                <UserCompanyRolesFields
                                    companies={companies}
                                    roles={roles}
                                    initial={user?.company_roles}
                                    errors={errors}
                                />
                            )}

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
