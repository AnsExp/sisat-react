import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Company, Paginated, SisatActivity, SisatModule } from '@/types';
import CaseStoreDialog from './case-store-dialog';
import { formatCaseDate } from './format';
import StageAdvanceDialog from './stage-advance-dialog';
import StageColumn, { StageColumnSkeleton } from './stage-column';
import StageTotals from './stage-totals';
import type {
    BoardStage,
    CaseEmployee,
    CaseTypeOption,
    CaseWithEmployee,
    StageTotals as Totals,
} from './types';

/** Props the server sends to every page of cases (CaseBoardData::boardProps). */
export type CasesPageProps<TCase extends CaseWithEmployee> = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    stages: BoardStage[];
    progress?: number;
    totals?: Totals;
    employees?: CaseEmployee[];
    /** Cases of each column, as "{stage}_cases". Deferred. */
    [columnProp: `${string}_cases`]: Paginated<TCase> | undefined;
};

type CaseBoardLayoutProps<TCase extends CaseWithEmployee> = {
    page: CasesPageProps<TCase>;
    /** Text under the title: what the activity is about. */
    description: string;
    types: CaseTypeOption[];
    /** Name of the field of the type in the request. */
    typeField: string;
    /** Label of the type of a case. */
    caseTypeLabel: (boardCase: TCase) => string;
    /** Whether each case belongs to an employee. */
    hasEmployee: boolean;
    /** What the employee is in the case. */
    employeeLabel?: string;
    /** Title of the dialog that registers a case, and text of its button. */
    storeTitle: string;
    storeDescription: string;
    /** Labels of the type and the date in that dialog. */
    typeLabel?: string;
    dateLabel?: string;
    /** Indicators of the activity, under the totals of the stages. */
    indicators?: ReactNode;
    /** Extra content of a case, under its type and its worker. */
    renderExtra?: (boardCase: TCase) => ReactNode;
    /** Whether a case can move to its next stage; all can by default. */
    canAdvance?: (boardCase: TCase) => boolean;
    /** Other actions of a case, next to the button to advance it. */
    renderActions?: (boardCase: TCase) => ReactNode;
};

/** Name of the prop with the cases of a stage (CaseBoardData::columnProp). */
function columnProp(stage: BoardStage): `${string}_cases` {
    return `${stage.value}_cases`;
}

/**
 * Whole page of a board of cases: one column per stage, and the dialogs to
 * register the cases and advance them.
 */
export default function CaseBoardLayout<TCase extends CaseWithEmployee>({
    page,
    description,
    types,
    typeField,
    caseTypeLabel,
    hasEmployee,
    employeeLabel = 'Trabajador',
    storeTitle,
    storeDescription,
    typeLabel = 'Tipo',
    dateLabel = 'Fecha',
    indicators,
    renderExtra,
    canAdvance,
    renderActions,
}: CaseBoardLayoutProps<TCase>) {
    const { module, activity, stages } = page;
    const canRecord = useCanRecordActivity();
    const [isStoreDialogOpen, setIsStoreDialogOpen] = useState(false);
    const [caseToAdvance, setCaseToAdvance] = useState<TCase | null>(null);

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={page.currentCompany}
                module={module}
                activity={activity}
                description={description}
                actions={
                    canRecord && (
                        <CaseStoreDialog
                            module={module}
                            activity={activity}
                            title={storeTitle}
                            description={storeDescription}
                            types={types}
                            typeField={typeField}
                            typeLabel={typeLabel}
                            dateLabel={dateLabel}
                            hasEmployee={hasEmployee}
                            employeeLabel={employeeLabel}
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
                    )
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
                                    onAdvance={setCaseToAdvance}
                                    canAdvance={
                                        canRecord ? canAdvance : () => false
                                    }
                                    renderActions={
                                        canRecord ? renderActions : undefined
                                    }
                                    renderCase={(boardCase) => (
                                        <>
                                            <p className="font-medium">
                                                {caseTypeLabel(boardCase)}
                                            </p>
                                            {hasEmployee && (
                                                <p
                                                    className="text-muted-foreground"
                                                    title={employeeLabel}
                                                >
                                                    {boardCase.employee
                                                        ?.full_name ??
                                                        `${employeeLabel} no encontrado`}
                                                </p>
                                            )}
                                            {renderExtra?.(boardCase)}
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
                boardCase={caseToAdvance}
                summary={(boardCase) =>
                    `Caso #${boardCase.id} · ${caseTypeLabel(boardCase)} · ${formatCaseDate(boardCase.date)}`
                }
                onClose={() => setCaseToAdvance(null)}
            />
        </div>
    );
}
