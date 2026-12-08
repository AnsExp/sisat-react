import { Deferred, Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import CompaniesTable from '@/components/companies/companies-table';
import CompaniesTableSkeleton from '@/components/companies/companies-table-skeleton';
import CompanyFormDialog from '@/components/companies/company-form-dialog';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { index as companiesIndex } from '@/routes/companies';
import type { Company, Paginated } from '@/types';

type IndexProps = {
    companies?: Paginated<Company>;
};

export default function Index({ companies }: IndexProps) {
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);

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
                    {companies && <CompaniesTable companies={companies} />}
                </Deferred>
            </div>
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
