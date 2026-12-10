import { Download, Plus } from 'lucide-react';
import { useState } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import ProcessFormDialog from '@/components/sisat/process-mapping/process-form-dialog';
import ProcessMapDialog from '@/components/sisat/process-mapping/process-map-dialog';
import ProcessesTable from '@/components/sisat/process-mapping/processes-table';
import type { MappedProcess } from '@/components/sisat/process-mapping/types';
import { Button } from '@/components/ui/button';
import type { Company, SisatActivity, SisatModule } from '@/types';

type ProcessMappingProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
    can_export: boolean;
};

/**
 * Example processes while the page is visual only; they will come from the
 * server (App\Http\Sisat\GuidancePlanning\ProcessMapping).
 */
const exampleProcesses: MappedProcess[] = [
    {
        id: 1,
        name: 'Recepción de materia prima',
        process_map: { filename: 'mapa-recepcion-materia-prima.pdf' },
    },
    { id: 2, name: 'Mover producto', process_map: null },
    {
        id: 3,
        name: 'Almacenamiento en bodega',
        process_map: { filename: 'almacenamiento-bodega.pdf' },
    },
    { id: 4, name: 'Despacho de pedidos', process_map: null },
];

/**
 * Page of the "process mapping" activity of the "guidance and planning"
 * SISAT module: the processes of the work activity and their maps.
 */
export default function ProcessMapping({
    company,
    module,
    activity,
    can_export,
}: ProcessMappingProps) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [processToMap, setProcessToMap] = useState<MappedProcess | null>(
        null,
    );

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
                    </>
                }
            />

            <ProcessesTable
                processes={exampleProcesses}
                onUploadMap={setProcessToMap}
            />

            <ProcessMapDialog
                process={processToMap}
                onClose={() => setProcessToMap(null)}
            />
        </div>
    );
}
