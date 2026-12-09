import { Deferred, Head, setLayoutProps } from '@inertiajs/react';
import { Plus, Upload } from 'lucide-react';
import { useState } from 'react';
import EmployeeFormDialog from '@/components/employees/employee-form-dialog';
import EmployeeImportDialog from '@/components/employees/employee-import-dialog';
import EmployeesTable from '@/components/employees/employees-table';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    index as companiesIndex,
    show as companiesShow,
} from '@/routes/companies';
import { index as employeesIndex } from '@/routes/employees';
import type { Company, Employee, Paginated } from '@/types';
import CompaniesTableSkeleton from '@/components/table-skeleton';

type IndexProps = {
    company: Company;
    data: Paginated<Employee>;
};

export default function Index({ company, data }: IndexProps) {
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);
    const [isImportDialogOpen, setIsImportDialogOpen] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Empresas', href: companiesIndex() },
            { title: company.name, href: companiesShow(company.slug) },
            { title: 'Empleados', href: employeesIndex(company.slug) },
        ],
    });

    return (
        <>
            <Head title={`Empleados - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Empleados"
                        description={`Empleados registrados en ${company.name}`}
                    />
                    <div className="flex gap-2">
                        <EmployeeImportDialog
                            company={company}
                            open={isImportDialogOpen}
                            onOpenChange={setIsImportDialogOpen}
                            trigger={
                                <Button variant="outline">
                                    <Upload />
                                    Importar
                                </Button>
                            }
                        />
                        <EmployeeFormDialog
                            company={company}
                            open={isCreateDialogOpen}
                            onOpenChange={setIsCreateDialogOpen}
                            trigger={
                                <Button>
                                    <Plus />
                                    Nuevo empleado
                                </Button>
                            }
                        />
                    </div>
                </div>
                <Deferred data="data" fallback={<CompaniesTableSkeleton />}>
                    <EmployeesTable
                        employees={data}
                        companySlug={company.slug}
                    />
                </Deferred>
            </div>
        </>
    );
}
