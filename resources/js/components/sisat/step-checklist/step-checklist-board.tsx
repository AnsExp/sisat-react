import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import TableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import sisat from '@/routes/sisat';
import type { Company, SisatActivity, SisatModule } from '@/types';
import EvidenceDialog from './evidence-dialog';
import ItemStoreDialog from './item-store-dialog';
import StepChecklistTable from './step-checklist-table';
import type { ChecklistExtraColumn } from './step-checklist-table';
import StepSummary from './step-summary';
import type { Checklist, ChecklistItem, ChecklistStep } from './types';

/** Props the server sends to every step checklist page (StepChecklistData). */
export type StepChecklistPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    steps: ChecklistStep[];
    items_are_entered: boolean;
    progress?: number;
    checklist?: Checklist;
};

type StepChecklistBoardProps = StepChecklistPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
    /** Title of the first column and of the evidences: "GES", "Puesto"... */
    label: string;
    /** Name of the items in the summary: "GES", "Puestos"... */
    summaryLabel: string;
    /** Text of the add button, when the items are entered here. */
    addText?: string;
    /** Label of the name in the add dialog; defaults to the label. */
    fieldLabel?: string;
    placeholder?: string;
    /** Shown when there are no items. */
    emptyDescription: string;
    /** Whether to show the counts of each step above the table. */
    showSummary?: boolean;
    /** Extra column of the table, for data only this activity has. */
    extraColumn?: ChecklistExtraColumn;
};

/**
 * Whole page of a step checklist activity: header, progress, summary and
 * the table, plus the dialogs to add items, attach evidences and remove
 * items (only when they are entered in the activity).
 */
export default function StepChecklistBoard({
    currentCompany: company,
    module,
    activity,
    steps,
    items_are_entered: itemsAreEntered,
    progress,
    checklist,
    description,
    label,
    summaryLabel,
    addText = 'Agregar',
    fieldLabel = label,
    placeholder,
    emptyDescription,
    showSummary = true,
    extraColumn,
}: StepChecklistBoardProps) {
    const canRecord = useCanRecordActivity();
    const [isStoreDialogOpen, setIsStoreDialogOpen] = useState(false);
    const [itemWithEvidences, setItemWithEvidences] =
        useState<ChecklistItem | null>(null);
    const [itemToDelete, setItemToDelete] = useState<ChecklistItem | null>(
        null,
    );

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description={description}
                actions={
                    canRecord &&
                    itemsAreEntered && (
                        <ItemStoreDialog
                            module={module}
                            activity={activity}
                            open={isStoreDialogOpen}
                            onOpenChange={setIsStoreDialogOpen}
                            title={addText}
                            fieldLabel={fieldLabel}
                            placeholder={placeholder}
                            trigger={
                                <Button>
                                    <Plus />
                                    {addText}
                                </Button>
                            }
                        />
                    )
                }
            />

            <ActivityProgress progress={progress} />

            <Deferred data="checklist" fallback={<TableSkeleton />}>
                {checklist && (
                    <div className="flex flex-col gap-4">
                        {showSummary && (
                            <StepSummary
                                steps={steps}
                                totals={checklist.totals}
                                label={summaryLabel}
                            />
                        )}
                        <StepChecklistTable
                            module={module}
                            activity={activity}
                            steps={steps}
                            items={checklist.items}
                            label={label}
                            emptyTitle="Aún no hay registros"
                            emptyDescription={
                                canRecord || !itemsAreEntered
                                    ? emptyDescription
                                    : 'Todavía no se ha registrado nada en esta actividad.'
                            }
                            onEvidences={setItemWithEvidences}
                            onDelete={
                                canRecord && itemsAreEntered
                                    ? setItemToDelete
                                    : undefined
                            }
                            extraColumn={extraColumn}
                        />
                    </div>
                )}
            </Deferred>

            <EvidenceDialog
                module={module}
                activity={activity}
                steps={steps}
                item={
                    checklist?.items.find(
                        (item) => item.id === itemWithEvidences?.id,
                    ) ?? itemWithEvidences
                }
                onClose={() => setItemWithEvidences(null)}
            />

            {itemsAreEntered && (
                <ConfirmDeleteDialog
                    form={sisat.result.form({ module, activity })}
                    open={itemToDelete !== null}
                    onOpenChange={(open) => !open && setItemToDelete(null)}
                    title="Eliminar ítem"
                    description={`Se eliminará «${itemToDelete?.name ?? ''}» junto con sus pasos marcados. Esta acción no se puede deshacer.`}
                >
                    <input type="hidden" name="step" value="delete" />
                    <input
                        type="hidden"
                        name="result[id]"
                        value={itemToDelete?.id}
                    />
                </ConfirmDeleteDialog>
            )}
        </div>
    );
}
