import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import ControlSummary from '@/components/sisat/hierarchy-risk-controls/control-summary';
import MeasureStoreDialog from '@/components/sisat/hierarchy-risk-controls/measure-store-dialog';
import MeasuresTable from '@/components/sisat/hierarchy-risk-controls/measures-table';
import type {
    ControlMeasure,
    ControlOptions,
    ControlPlan,
    ControlSuggestions,
} from '@/components/sisat/hierarchy-risk-controls/types';
import TableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import sisat from '@/routes/sisat';
import type { Company, SisatActivity, SisatModule } from '@/types';

type HierarchyRiskControlsProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    options: ControlOptions;
    suggestions: ControlSuggestions;
    progress?: number;
    plan?: ControlPlan;
};

/**
 * Page of the "hierarchy of risk controls" activity of the "preventive
 * actions" SISAT module (literal 4.a): the control measures of the
 * significant risks. The progress is implemented ÷ measures.
 */
export default function HierarchyRiskControls({
    currentCompany: company,
    module,
    activity,
    options,
    suggestions,
    progress,
    plan,
}: HierarchyRiskControlsProps) {
    const canRecord = useCanRecordActivity();
    const [isStoreOpen, setIsStoreOpen] = useState(false);
    const [measureToDelete, setMeasureToDelete] =
        useState<ControlMeasure | null>(null);

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description="Control de riesgos laborales según la jerarquía de controles."
                actions={
                    canRecord && (
                        <Button onClick={() => setIsStoreOpen(true)}>
                            <Plus />
                            Nueva medida
                        </Button>
                    )
                }
            />

            <ActivityProgress progress={progress} />

            <Deferred data="plan" fallback={<TableSkeleton />}>
                {plan && (
                    <div className="flex flex-col gap-4">
                        <ControlSummary
                            plan={plan}
                            hierarchy={options.hierarchy}
                        />
                        <MeasuresTable
                            module={module}
                            activity={activity}
                            options={options}
                            measures={plan.items}
                            onDelete={setMeasureToDelete}
                        />
                    </div>
                )}
            </Deferred>

            <MeasureStoreDialog
                module={module}
                activity={activity}
                options={options}
                suggestions={suggestions}
                open={isStoreOpen}
                onOpenChange={setIsStoreOpen}
            />

            <ConfirmDeleteDialog
                form={sisat.result.form({ module, activity })}
                open={measureToDelete !== null}
                onOpenChange={(open) => !open && setMeasureToDelete(null)}
                title="Eliminar medida"
                description={`Se eliminará «${measureToDelete?.measure ?? ''}» del plan de control. Esta acción no se puede deshacer.`}
            >
                <input type="hidden" name="step" value="delete" />
                <input
                    type="hidden"
                    name="result[id]"
                    value={measureToDelete?.id ?? ''}
                />
            </ConfirmDeleteDialog>
        </div>
    );
}
