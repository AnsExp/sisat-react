import { Card } from '@/components/ui/card';
import type { ChecklistStep, ChecklistTotals } from './types';

type StepSummaryProps = {
    steps: ChecklistStep[];
    totals: ChecklistTotals;
    /** Name of the items: "GES", "Puestos"... */
    label: string;
};

/**
 * How many items the board has and how many reached each step, with the
 * percentage over the items.
 */
export default function StepSummary({
    steps,
    totals,
    label,
}: StepSummaryProps) {
    const percentageOf = (count: number): number | null =>
        totals.items > 0 ? Math.round((count / totals.items) * 100) : null;

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <div className="grid grid-cols-2 divide-x divide-y sm:grid-cols-3 lg:flex lg:divide-y-0">
                <div className="flex flex-col px-4 py-3 lg:flex-1">
                    <span className="text-xl leading-tight font-bold tabular-nums">
                        {totals.items}
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {label}
                    </span>
                </div>
                {steps.map((step) => {
                    const count = totals.steps[step.value] ?? 0;
                    const percentage = percentageOf(count);

                    return (
                        <div
                            key={step.value}
                            className="flex flex-col px-4 py-3 lg:flex-1"
                        >
                            <span className="flex items-baseline gap-1.5">
                                <span className="text-xl leading-tight font-bold tabular-nums">
                                    {count}
                                </span>
                                {percentage !== null && (
                                    <span className="text-xs text-muted-foreground tabular-nums">
                                        {percentage}%
                                    </span>
                                )}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {step.plural_label}
                            </span>
                        </div>
                    );
                })}
            </div>
        </Card>
    );
}
