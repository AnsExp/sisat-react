import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Download, Plus } from 'lucide-react';
import { useState } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import ProcessDeleteDialog from '@/components/sisat/process-mapping/process-delete-dialog';
import ProcessFormDialog from '@/components/sisat/process-mapping/process-form-dialog';
import ProcessMapDialog from '@/components/sisat/process-mapping/process-map-dialog';
import ProcessesTable from '@/components/sisat/process-mapping/processes-table';
import type { MappedProcess } from '@/components/sisat/process-mapping/types';
import { Button } from '@/components/ui/button';
import type { Company, Paginated, SisatActivity, SisatModule } from '@/types';
import { Deferred } from '@inertiajs/react';
import TableSkeleton from '@/components/table-skeleton';

type ProcessMappingProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    can_export: boolean;
    progress?: number;
    pagination?: Paginated<MappedProcess>;
};

/**
 * Page of the "process mapping" activity of the "guidance and planning"
 * SISAT module: the processes of the work activity and their maps.
 */
export default function ProcessMapping({
    currentCompany: company,
    module,
    pagination,
    activity,
    progress,
    can_export,
}: ProcessMappingProps) {
    const canRecord = useCanRecordActivity();
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [processToMap, setProcessToMap] = useState<MappedProcess | null>(
        null,
    );
    const [processToDelete, setProcessToDelete] =
        useState<MappedProcess | null>(null);

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description="Mapeo de los procesos de la actividad laboral y de los métodos de trabajo."
                actions={
                    <>
                        {can_export && (
                            <Button variant="outline">
                                <Download />
                                Exportar
                            </Button>
                        )}
                        {canRecord && (
                            <ProcessFormDialog
                                open={isFormOpen}
                                company={company}
                                module={module}
                                activity={activity}
                                onOpenChange={setIsFormOpen}
                                trigger={
                                    <Button>
                                        <Plus />
                                        Nuevo proceso
                                    </Button>
                                }
                            />
                        )}
                    </>
                }
            />

            <ActivityProgress progress={progress} />

            <Deferred data="pagination" fallback={<TableSkeleton />}>
                {pagination && (
                    <ProcessesTable
                        processes={pagination}
                        onUploadMap={setProcessToMap}
                        onDelete={setProcessToDelete}
                    />
                )}
            </Deferred>

            <ProcessMapDialog
                company={company}
                module={module}
                activity={activity}
                process={processToMap}
                onClose={() => setProcessToMap(null)}
            />

            <ProcessDeleteDialog
                company={company}
                module={module}
                activity={activity}
                process={processToDelete}
                onClose={() => setProcessToDelete(null)}
            />
        </div>
    );
}
