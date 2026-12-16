import { Plus, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import DateRangeFields from '@/components/vulnerability-groups/date-range-fields';
import type { DateRange } from '@/types';

/** The same span of time just before the given period. */
export function previousPeriod({ from, to }: DateRange): DateRange {
    const start = new Date(`${from}T00:00:00Z`);
    const end = new Date(`${to}T00:00:00Z`);
    const days = Math.round((end.getTime() - start.getTime()) / 86_400_000);
    const previousEnd = new Date(start.getTime() - 86_400_000);
    const previousStart = new Date(previousEnd.getTime() - days * 86_400_000);

    return {
        from: previousStart.toISOString().slice(0, 10),
        to: previousEnd.toISOString().slice(0, 10),
    };
}

type PeriodsFormProps = {
    periods: DateRange[];
    onChange: (periods: DateRange[]) => void;
    onSubmit: () => void;
    maxPeriods: number;
    /** Whether the periods differ from the ones shown. */
    isDirty: boolean;
    isRefreshing: boolean;
};

/**
 * Periods of time of a dashboard: one or more ranges, to compare them. A
 * new period starts as the same span just before the first one.
 */
export default function PeriodsForm({
    periods,
    onChange,
    onSubmit,
    maxPeriods,
    isDirty,
    isRefreshing,
}: PeriodsFormProps) {
    return (
        <form
            className="flex flex-col gap-3 rounded-xl border p-4"
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
        >
            {periods.map((period, index) => (
                <div key={index} className="flex flex-wrap items-center gap-2">
                    <span className="w-20 text-sm font-medium">
                        Periodo {index + 1}
                    </span>
                    <DateRangeFields
                        id={`period-${index}`}
                        label={`Periodo ${index + 1}`}
                        value={period}
                        onChange={(range) =>
                            onChange(
                                periods.map((current, position) =>
                                    position === index ? range : current,
                                ),
                            )
                        }
                    />
                    {periods.length > 1 && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={`Quitar el periodo ${index + 1}`}
                            onClick={() =>
                                onChange(
                                    periods.filter(
                                        (_, position) => position !== index,
                                    ),
                                )
                            }
                        >
                            <X />
                        </Button>
                    )}
                </div>
            ))}

            <div className="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={periods.length >= maxPeriods}
                    onClick={() =>
                        onChange([...periods, previousPeriod(periods[0])])
                    }
                >
                    <Plus />
                    Comparar con otro periodo
                </Button>
                <Button
                    type="submit"
                    size="sm"
                    disabled={!isDirty || isRefreshing}
                >
                    {isRefreshing && <Spinner />}
                    Aplicar
                </Button>
                {periods.length >= maxPeriods && (
                    <span className="text-xs text-muted-foreground">
                        Se pueden comparar hasta {maxPeriods} periodos.
                    </span>
                )}
            </div>
        </form>
    );
}
