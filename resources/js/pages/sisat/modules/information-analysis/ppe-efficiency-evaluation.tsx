import { useState } from "react";
import {
    PpeReplacementCell,
    PpeReplacementDialog,
} from "@/components/sisat/step-checklist/ppe-replacement";
import StepChecklistBoard from "@/components/sisat/step-checklist/step-checklist-board";
import type { StepChecklistPageProps } from "@/components/sisat/step-checklist/step-checklist-board";
import type { ChecklistItem } from "@/components/sisat/step-checklist/types";

/**
 * Page of the "PPE efficiency evaluation" activity of the "information
 * analysis" SISAT module: a step checklist over the PPE the user adds here,
 * with the replacement of each one.
 */
export default function PpeEfficiencyEvaluation(props: StepChecklistPageProps) {
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const selected =
        props.checklist?.items.find((item) => item.id === selectedId) ?? null;

    return (
        <>
            <StepChecklistBoard
                {...props}
                description="Evaluación y control de la eficacia de los equipos de protección personal y colectiva."
                label="EPP / protección"
                summaryLabel="Ítems"
                addText="Agregar EPP"
                fieldLabel="EPP / protección"
                placeholder="Ej.: Protector auditivo, Guardas de prensas"
                emptyDescription="Usa «Agregar EPP» para crear la lista."
                showSummary={false}
                extraColumn={{
                    label: "Reposición",
                    cell: (item: ChecklistItem) => (
                        <PpeReplacementCell
                            item={item}
                            onOpen={(item) => setSelectedId(item.id)}
                        />
                    ),
                }}
            />

            <PpeReplacementDialog
                module={props.module}
                activity={props.activity}
                item={selected}
                onClose={() => setSelectedId(null)}
            />
        </>
    );
}
