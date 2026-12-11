import { Deferred } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import { formatCaseDate } from '@/components/sisat/case-board/format';
import StageAdvanceDialog from '@/components/sisat/case-board/stage-advance-dialog';
import StageColumn, {
    StageColumnSkeleton,
} from '@/components/sisat/case-board/stage-column';
import StageTotals from '@/components/sisat/case-board/stage-totals';
import type {
    BoardStage,
    StageTotals as Totals,
} from '@/components/sisat/case-board/types';
import IncidentStoreDialog from '@/components/sisat/data-review/incident-store-dialog';
import type {
    IncidentEmployee,
    WorkIncident,
    WorkIncidentTypeOption,
} from '@/components/sisat/data-review/types';
import { Button } from '@/components/ui/button';
import type { Company, Paginated, SisatActivity, SisatModule } from '@/types';

type DataReviewProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    stages: BoardStage[];
    work_incident_types: WorkIncidentTypeOption[];
    progress?: number;
    totals?: Totals;
    employees?: IncidentEmployee[];
    /** Cases of each column, as "{stage}_cases". Deferred. */
    [columnProp: `${string}_cases`]: Paginated<WorkIncident> | undefined;
};

/** Name of the prop with the cases of a stage (DataReview::columnProp). */
function columnProp(stage: BoardStage): `${string}_cases` {
    return `${stage.value}_cases`;
}

function incidentSummary(incident: WorkIncident): string {
    return `Caso #${incident.id} · ${incident.work_incident_label} · ${formatCaseDate(incident.date)}`;
}

/**
 * Page of the "data review" activity of the "guidance and planning" SISAT
 * module: a board with the cases of work accidents, occupational diseases
 * and incidents, one column per stage (registered → classified → analyzed).
 */
export default function DataReview(props: DataReviewProps) {
    const {
        currentCompany: company,
        module,
        activity,
        stages,
        work_incident_types: workIncidentTypes,
        progress,
        totals,
        employees,
    } = props;
    const [isStoreDialogOpen, setIsStoreDialogOpen] = useState(false);
    const [incidentToAdvance, setIncidentToAdvance] =
        useState<WorkIncident | null>(null);

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description="Revisión de los datos disponibles de accidentes de trabajo, enfermedades ocupacionales e incidentes."
                actions={
                    <IncidentStoreDialog
                        module={module}
                        activity={activity}
                        workIncidentTypes={workIncidentTypes}
                        employees={employees}
                        open={isStoreDialogOpen}
                        onOpenChange={setIsStoreDialogOpen}
                        trigger={
                            <Button>
                                <Plus />
                                Nuevo caso
                            </Button>
                        }
                    />
                }
            />

            <ActivityProgress progress={progress} />

            <StageTotals stages={stages} totals={totals} />

            <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">
                {stages.map((stage) => {
                    const cases = props[columnProp(stage)];

                    return (
                        <Deferred
                            key={stage.value}
                            data={columnProp(stage)}
                            fallback={<StageColumnSkeleton />}
                        >
                            {cases && (
                                <StageColumn
                                    stages={stages}
                                    stage={stage}
                                    cases={cases}
                                    propName={columnProp(stage)}
                                    onAdvance={setIncidentToAdvance}
                                    renderCase={(incident) => (
                                        <>
                                            <p className="font-medium">
                                                {incident.work_incident_label}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {incident.employee?.full_name ??
                                                    'Trabajador no encontrado'}
                                            </p>
                                        </>
                                    )}
                                />
                            )}
                        </Deferred>
                    );
                })}
            </div>

            <StageAdvanceDialog
                module={module}
                activity={activity}
                stages={stages}
                boardCase={incidentToAdvance}
                summary={incidentSummary}
                onClose={() => setIncidentToAdvance(null)}
            />
        </div>
    );
}
