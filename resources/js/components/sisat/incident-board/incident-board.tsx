import { Deferred } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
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
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Company, Paginated, SisatActivity, SisatModule } from '@/types';
import IncidentStoreDialog from './incident-store-dialog';
import type {
    IncidentEmployee,
    WorkIncident,
    WorkIncidentTypeOption,
} from './types';

/** Props the server sends to every board of incidents (IncidentBoardData). */
export type IncidentBoardPageProps<TCase extends WorkIncident = WorkIncident> =
    {
        currentCompany: Company;
        module: SisatModule;
        activity: SisatActivity;
        stages: BoardStage[];
        work_incident_types: WorkIncidentTypeOption[];
        progress?: number;
        totals?: Totals;
        employees?: IncidentEmployee[];
        /** Cases of each column, as "{stage}_cases". Deferred. */
        [columnProp: `${string}_cases`]: Paginated<TCase> | undefined;
    };

type IncidentBoardProps<TCase extends WorkIncident> = {
    page: IncidentBoardPageProps<TCase>;
    /** Text under the title: what the activity is about. */
    description: string;
    /** Title of the dialog that registers a case, and text of its button. */
    storeTitle: string;
    storeDescription: string;
    /** Indicators of the activity, under the totals of the stages. */
    indicators?: ReactNode;
    /** Extra content of a case, under its type and its worker. */
    renderExtra?: (incident: TCase) => ReactNode;
};

/** Name of the prop with the cases of a stage (IncidentBoardData::columnProp). */
function columnProp(stage: BoardStage): `${string}_cases` {
    return `${stage.value}_cases`;
}

function incidentSummary(incident: WorkIncident): string {
    return `Caso #${incident.id} · ${incident.work_incident_label} · ${formatCaseDate(incident.date)}`;
}

/**
 * Whole page of a board of incidents: the cases of the employees, one
 * column per stage, and the dialogs to register and advance them.
 */
export default function IncidentBoard<TCase extends WorkIncident>({
    page,
    description,
    storeTitle,
    storeDescription,
    indicators,
    renderExtra,
}: IncidentBoardProps<TCase>) {
    const { module, activity, stages } = page;
    const [isStoreDialogOpen, setIsStoreDialogOpen] = useState(false);
    const [incidentToAdvance, setIncidentToAdvance] = useState<TCase | null>(
        null,
    );

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={page.currentCompany}
                module={module}
                activity={activity}
                description={description}
                actions={
                    <IncidentStoreDialog
                        module={module}
                        activity={activity}
                        title={storeTitle}
                        description={storeDescription}
                        workIncidentTypes={page.work_incident_types}
                        employees={page.employees}
                        open={isStoreDialogOpen}
                        onOpenChange={setIsStoreDialogOpen}
                        trigger={
                            <Button>
                                <Plus />
                                {storeTitle}
                            </Button>
                        }
                    />
                }
            />

            <ActivityProgress progress={page.progress} />

            <StageTotals stages={stages} totals={page.totals} />

            {indicators}

            <div
                className={cn(
                    'grid grid-cols-1 items-start gap-4',
                    stages.length > 3
                        ? 'md:grid-cols-2 xl:grid-cols-4'
                        : 'lg:grid-cols-3',
                )}
            >
                {stages.map((stage) => {
                    const cases = page[columnProp(stage)];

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
                                            {renderExtra?.(incident)}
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
