import { useState } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import DiagnosisDocumentsDialog from '@/components/sisat/general-diagnosis/diagnosis-documents-dialog';
import EmployeesTable from '@/components/sisat/general-diagnosis/employees-table';
import type { DiagnosisFilter, } from '@/components/sisat/general-diagnosis/types';
import type { Company, Document, Employee, EmployeeFilters, Paginated, SisatActivity, SisatModule } from '@/types';
import { Deferred, router } from '@inertiajs/react';
import TableSkeleton from '@/components/table-skeleton';
import DataPagination from '@/components/data-pagination';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import DiagnosisStoreDialog from '@/components/sisat/general-diagnosis/diagnosis-store-dialog';

type GeneralDiagnosisProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    filters: EmployeeFilters;
    progress?: number;
    data?: Paginated<Employee>
    propName?: string;
    pageName?: string;
    documents?: Document[];
};

/**
 * Page of the "general diagnosis" activity of the "guidance and planning"
 * SISAT module: the diagnosis of the health at work of each employee.
 */
export default function GeneralDiagnosis({
    data,
    currentCompany: company,
    module,
    activity,
    documents,
    propName = 'data',
    pageName = 'page',
}: GeneralDiagnosisProps) {
    const [filter, setFilter] = useState<DiagnosisFilter>('all');
    const [employeeDocuments, setEmployeeDocuments] = useState<Employee | null>(null);
    const [employeeToDiagnose, setEmployeeToDiagnose] = useState<Employee | null>(null);
    const [isRefreshing] = useState(false);
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(propName, pageName,);
    const isBusy = isLoading || isRefreshing;

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description="Diagnóstico de salud en el trabajo de cada trabajador, con su historial de exámenes."
            />

            <Deferred
                data='data'
                fallback={<TableSkeleton />}
                children={
                    data &&
                    <>
                        <ToggleGroup
                            type="single"
                            variant="outline"
                            size="sm"
                            value={filter}
                            onValueChange={(value) => {
                                if (value) {
                                    setFilter(value as DiagnosisFilter);
                                    router.reload({
                                        only: ['data'],
                                        data: {
                                            filter: value,
                                            page: 1,
                                        },
                                    });
                                }
                            }}
                        >
                            <ToggleGroupItem value="all">Todos</ToggleGroupItem>
                            <ToggleGroupItem value="diagnosed">Diagnosticados</ToggleGroupItem>
                            <ToggleGroupItem value="undiagnosed">Sin diagnosticar</ToggleGroupItem>
                        </ToggleGroup>
                        <EmployeesTable
                            employees={data?.data ?? []}
                            filter={filter}
                            onShowDocuments={employee => {
                                router.reload({
                                    only: ['documents'],
                                    data: {
                                        employeeId: employee.id,
                                    },
                                    onSuccess: () => {
                                        setEmployeeDocuments(employee);
                                    }
                                });
                            }}
                            onUploadDiagnosis={setEmployeeToDiagnose}
                        />
                        <DataPagination
                            meta={data.meta}
                            pageUrl={pageUrl}
                            onPageChange={goToPage}
                            disabled={isBusy}
                        />
                    </>
                } />

            <DiagnosisStoreDialog
                module={module}
                activity={activity}
                employee={employeeToDiagnose}
                onClose={() => setEmployeeToDiagnose(null)}
            />

            <DiagnosisDocumentsDialog
                employee={employeeDocuments}
                documents={documents ?? []}
                onClose={() => setEmployeeDocuments(null)}
            />
        </div>
    );
}
