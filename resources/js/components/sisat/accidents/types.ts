import type { StageDocument } from '@/components/sisat/case-board/types';
import type { WorkIncident } from '@/components/sisat/incident-board/types';

/** Why a case was closed before its corrective actions were closed. */
export type ClosureReason = {
    value: string;
    label: string;
    description: string;
};

/** A case of the "accident investigation procedure" board. */
export type AccidentCase = WorkIncident & {
    /** Null for the incidents and once the notice was presented. */
    pending_notice: { due: string; is_overdue: boolean } | null;
    /** Its corrective actions are closed, or it was closed with a reason. */
    is_closed: boolean;
    /** The early closure, with its reason; null otherwise. */
    closure: {
        reason: string;
        reason_label: string;
        date: string | null;
        details: string | null;
        document: StageDocument | null;
    } | null;
    /** Times it was reopened. */
    reopenings: number;
};
