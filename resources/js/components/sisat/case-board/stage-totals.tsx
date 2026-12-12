import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import type { BoardStage, StageTotals as Totals } from './types';

type StageTotalsProps = {
    stages: BoardStage[];
    /** Undefined while the deferred prop loads: a skeleton is shown. */
    totals?: Totals;
};

/**
 * How many cases reached each stage. From the second stage on, also the
 * percentage of the registered cases, which is the base of the compliance.
 */
export default function StageTotals({ stages, totals }: StageTotalsProps) {
    const registered = totals?.[stages[0]?.value] ?? 0;

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <div
                className={cn(
                    'grid grid-cols-1 divide-y sm:divide-x sm:divide-y-0',
                    stages.length > 3 ? 'sm:grid-cols-4' : 'sm:grid-cols-3',
                )}
            >
                {stages.map((stage, index) => {
                    const total = totals?.[stage.value] ?? 0;
                    const percentage =
                        index > 0 && registered > 0
                            ? Math.round((total / registered) * 100)
                            : null;

                    return (
                        <div
                            key={stage.value}
                            className="flex items-baseline gap-2 px-4 py-3"
                        >
                            {totals === undefined ? (
                                <Skeleton className="h-7 w-10" />
                            ) : (
                                <span className="text-xl leading-tight font-bold tabular-nums">
                                    {total}
                                </span>
                            )}
                            <span className="text-xs text-muted-foreground">
                                {stage.plural_label}
                            </span>
                            {percentage !== null && (
                                <span className="ms-auto text-xs font-medium text-muted-foreground tabular-nums">
                                    {percentage}%
                                </span>
                            )}
                        </div>
                    );
                })}
            </div>
        </Card>
    );
}
