import {
    ComplianceBar,
    ComplianceStatusLabel,
    formatPercentage,
} from '@/components/sisat/compliance-status';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import type { ComplianceStatus } from '@/types';

type ActivityProgressProps = {
    /**
     * Progress of the activity, from 0 (nothing done) to 1 (completed).
     * Undefined while the deferred prop loads: a skeleton is shown.
     */
    progress?: number;
};

/** Status of a percentage, with the same limits as SisatProgressService. */
function statusOf(percentage: number): ComplianceStatus {
    if (percentage >= 100) {
        return 'completed';
    }

    return percentage > 0 ? 'in_progress' : 'pending';
}

/**
 * Progress of a SISAT activity, shared by every activity page.
 */
export default function ActivityProgress({ progress }: ActivityProgressProps) {
    if (progress === undefined) {
        return <Skeleton className="h-28 rounded-xl" />;
    }

    const percentage =
        Math.round(Math.min(Math.max(progress, 0), 1) * 1000) / 10;
    const status = statusOf(percentage);

    return (
        <Card className="py-5">
            <CardContent className="flex flex-col gap-4 px-5">
                <div className="flex flex-wrap items-end justify-between gap-2">
                    <div className="flex flex-col">
                        <span className="text-sm text-muted-foreground">
                            Avance de la actividad
                        </span>
                        <span className="text-4xl font-semibold tabular-nums">
                            {formatPercentage(percentage)}
                        </span>
                    </div>
                    <ComplianceStatusLabel
                        status={status}
                        className="text-sm"
                    />
                </div>
                <ComplianceBar
                    progress={percentage}
                    status={status}
                    className="h-3"
                />
            </CardContent>
        </Card>
    );
}
