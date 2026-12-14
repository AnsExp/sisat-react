import type { ReactNode } from 'react';
import DataPagination from '@/components/data-pagination';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { cn } from '@/lib/utils';
import type { Paginated, User } from '@/types';

type UsersTableProps = {
    users: Paginated<User>;
    propName?: string;
    pageName?: string;
    /** Actions shown at the end of each row (e.g. edit and delete). */
    renderAction?: (user: User) => ReactNode;
};

/** How many companies the user works on, e.g. "2 empresas". */
const companiesLabel = (count: number): string =>
    count === 0
        ? 'Sin empresas'
        : `${count} ${count === 1 ? 'empresa' : 'empresas'}`;

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'medium' });

export default function UsersTable({
    users,
    propName = 'data',
    pageName = 'page',
    renderAction,
}: UsersTableProps) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        propName,
        pageName,
    );

    return (
        <div className="flex flex-col gap-4">
            <div
                className={cn(
                    'rounded-xl border transition-opacity',
                    isLoading && 'opacity-50',
                )}
                aria-busy={isLoading}
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="px-4">Usuario</TableHead>
                            <TableHead className="px-4">Acceso</TableHead>
                            <TableHead className="px-4">Registrado</TableHead>
                            <TableHead className="px-4">
                                <span className="sr-only">Acciones</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={4}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    No hay usuarios registrados.
                                </TableCell>
                            </TableRow>
                        ) : (
                            users.data.map((user) => (
                                <TableRow key={user.id}>
                                    <TableCell className="px-4">
                                        <p className="font-medium">
                                            {user.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {user.email}
                                        </p>
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {user.is_super_admin ? (
                                            <Badge>Super administrador</Badge>
                                        ) : (
                                            <span className="text-sm text-muted-foreground">
                                                {companiesLabel(
                                                    user.company_roles
                                                        ?.length ?? 0,
                                                )}
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell className="px-4 text-sm tabular-nums">
                                        {user.created_at
                                            ? dateFormatter.format(
                                                  new Date(user.created_at),
                                              )
                                            : '—'}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        <div className="flex justify-end gap-2">
                                            {renderAction?.(user)}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            <DataPagination
                meta={users.meta}
                pageUrl={pageUrl}
                onPageChange={goToPage}
                disabled={isLoading}
            />
        </div>
    );
}
