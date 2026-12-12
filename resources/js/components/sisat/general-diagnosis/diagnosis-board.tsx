import { useState } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import DiagnosisDocumentsDialog from './diagnosis-documents-dialog';
import EmployeesTable from './employees-table';
import type { DiagnosisFilter } from './types';
import type {
    Company,
    Document,
    Employee,
    Paginated,
    SisatActivity,
    SisatModule,
} from '@/types';
import { Deferred, router } from '@inertiajs/react';
import TableSkeleton from '@/components/table-skeleton';
import DataPagination from '@/components/data-pagination';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import DiagnosisStoreDialog from './diagnosis-store-dialog';

/** Props the server sends to every diagnosis page (DiagnosisData). */
export type DiagnosisPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    data?: Paginated<Employee>;
    propName?: string;
    pageName?: string;
    documents?: Document[];
};

type DiagnosisBoardProps = DiagnosisPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
    /** Name of the diagnosis in the dialogs: "diagnóstico mental"... */
    diagnosisName: string;
};

/**
 * Whole page of a diagnosis activity: the employees of the company, filtered
 * by whether their diagnosis is current, with its upload and its history.
 */
export default function DiagnosisBoard({
    data,
    currentCompany: company,
    module,
    activity,
    documents,
    propName = 'data',
    pageName = 'page',
    description,
    diagnosisName,
}: DiagnosisBoardProps) {
    const [filter, setFilter] = useState<DiagnosisFilter>('all');
    const [employeeDocuments, setEmployeeDocuments] = useState<Employee | null>(
        null,
    );
    const [employeeToDiagnose, setEmployeeToDiagnose] =
        useState<Employee | null>(null);
    const [isRefreshing] = useState(false);
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        propName,
        pageName,
    );
    const isBusy = isLoading || isRefreshing;

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description={description}
            />

            <Deferred
                data="data"
                fallback={<TableSkeleton />}
                children={
                    data && (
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
                                <ToggleGroupItem value="all">
                                    Todos
                                </ToggleGroupItem>
                                <ToggleGroupItem value="diagnosed">
                                    Diagnosticados
                                </ToggleGroupItem>
                                <ToggleGroupItem value="undiagnosed">
                                    Sin diagnosticar
                                </ToggleGroupItem>
                            </ToggleGroup>
                            <EmployeesTable
                                employees={data?.data ?? []}
                                filter={filter}
                                onShowDocuments={(employee) => {
                                    router.reload({
                                        only: ['documents'],
                                        data: {
                                            employeeId: employee.id,
                                        },
                                        onSuccess: () => {
                                            setEmployeeDocuments(employee);
                                        },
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
                    )
                }
            />

            <DiagnosisStoreDialog
                module={module}
                activity={activity}
                employee={employeeToDiagnose}
                diagnosisName={diagnosisName}
                onClose={() => setEmployeeToDiagnose(null)}
            />

            <DiagnosisDocumentsDialog
                employee={employeeDocuments}
                diagnosisName={diagnosisName}
                documents={documents ?? []}
                onClose={() => setEmployeeDocuments(null)}
            />
        </div>
    );
}
