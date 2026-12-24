import { Deferred, Head, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import UserController from '@/actions/App/Http/Controllers/UserController';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import Heading from '@/components/heading';
import TableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import UserFormDialog from '@/components/users/user-form-dialog';
import UsersTable from '@/components/users/users-table';
import { index as usersIndex } from '@/routes/users';
import type { CompanyRoleOption, Paginated, User } from '@/types';

type IndexProps = {
    /** Every company, by name, to assign roles. */
    companies: { id: number; name: string }[];
    roles: CompanyRoleOption[];
    data?: Paginated<User>;
};

/**
 * Users of the system, managed by super admins: create, edit and delete them
 * in dialogs.
 */
export default function Index({ companies, roles, data }: IndexProps) {
    const { auth } = usePage().props;
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<User | null>(null);
    const [deletingUser, setDeletingUser] = useState<User | null>(null);

    return (
        <>
            <Head title="Usuarios" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Usuarios"
                        description="Usuarios con acceso al sistema"
                    />
                    <UserFormDialog
                        companies={companies}
                        roles={roles}
                        open={isCreateDialogOpen}
                        onOpenChange={setIsCreateDialogOpen}
                        trigger={
                            <Button>
                                <Plus />
                                Nuevo usuario
                            </Button>
                        }
                    />
                </div>

                <Deferred data="data" fallback={<TableSkeleton />}>
                    {data && (
                        <UsersTable
                            users={data}
                            renderAction={(user) => (
                                <>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        type="button"
                                        onClick={() => setEditingUser(user)}
                                        className="size-8"
                                        aria-label={`Editar ${user.name}`}
                                    >
                                        <Pencil />
                                    </Button>
                                    {user.id !== auth.user.id && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            type="button"
                                            onClick={() =>
                                                setDeletingUser(user)
                                            }
                                            aria-label={`Eliminar ${user.name}`}
                                            className="size-8 text-destructive hover:text-destructive"
                                        >
                                            <Trash2 />
                                        </Button>
                                    )}
                                </>
                            )}
                        />
                    )}
                </Deferred>
            </div>

            {editingUser && (
                <UserFormDialog
                    key={editingUser.id}
                    open
                    onOpenChange={(open) => !open && setEditingUser(null)}
                    user={editingUser}
                    companies={companies}
                    roles={roles}
                    title={editingUser.name}
                    description="Actualiza los datos de acceso del usuario."
                />
            )}

            {deletingUser && (
                <ConfirmDeleteDialog
                    form={UserController.destroy.form(deletingUser.email)}
                    open
                    onOpenChange={(open) => !open && setDeletingUser(null)}
                    title="Eliminar usuario"
                    description={`¿Eliminar a «${deletingUser.name}»? Perderá el acceso y sus roles en todas las empresas.`}
                />
            )}
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Usuarios',
            href: usersIndex(),
        },
    ],
};
