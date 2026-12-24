import { Deferred, Head } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import CompanyController from '@/actions/App/Http/Controllers/CompanyController';
import CompaniesTable from '@/components/companies/companies-table';
import CompanyFormDialog from '@/components/companies/company-form-dialog';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import Heading from '@/components/heading';
import CompaniesTableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import { index as companiesIndex } from '@/routes/companies';
import type { Company, Paginated } from '@/types';

type IndexProps = {
    companies?: Paginated<Company>;
};

/**
 * Companies registered in the system: create, edit and delete them in
 * dialogs.
 */
export default function Index({ companies }: IndexProps) {
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);
    const [editingCompany, setEditingCompany] = useState<Company | null>(null);
    const [deletingCompany, setDeletingCompany] = useState<Company | null>(
        null,
    );

    return (
        <>
            <Head title="Empresas" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Empresas"
                        description="Empresas registradas en el sistema"
                    />
                    <CompanyFormDialog
                        open={isCreateDialogOpen}
                        onOpenChange={setIsCreateDialogOpen}
                        trigger={
                            <Button>
                                <Plus />
                                Nueva empresa
                            </Button>
                        }
                    />
                </div>

                <Deferred
                    data="companies"
                    fallback={<CompaniesTableSkeleton />}
                >
                    {companies && (
                        <CompaniesTable
                            companies={companies}
                            renderAction={(company) => (
                                <>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        type="button"
                                        onClick={() =>
                                            setEditingCompany(company)
                                        }
                                        className="size-8"
                                        aria-label={`Editar ${company.name}`}
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        type="button"
                                        onClick={() =>
                                            setDeletingCompany(company)
                                        }
                                        aria-label={`Eliminar ${company.name}`}
                                        className="size-8 text-destructive hover:text-destructive"
                                    >
                                        <Trash2 />
                                    </Button>
                                </>
                            )}
                        />
                    )}
                </Deferred>
            </div>

            {editingCompany && (
                <CompanyFormDialog
                    key={editingCompany.id}
                    open
                    onOpenChange={(open) => !open && setEditingCompany(null)}
                    company={editingCompany}
                    title={editingCompany.name}
                    description="Actualiza los datos de la empresa."
                />
            )}

            {deletingCompany && (
                <ConfirmDeleteDialog
                    form={CompanyController.destroy.form(deletingCompany.slug)}
                    open
                    onOpenChange={(open) => !open && setDeletingCompany(null)}
                    title="Eliminar empresa"
                    description={`¿Eliminar la empresa «${deletingCompany.name}»? Solo se puede eliminar si no tiene trabajadores ni resultados SISAT registrados.`}
                />
            )}
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Empresas',
            href: companiesIndex(),
        },
    ],
};
