import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type {
    Hazard,
    HazardConsequence,
    Probability,
    RiskMatrixOptions,
} from '@/types';
import {
    assessRisk,
    consequences,
    probabilities,
    riskLevelClasses,
} from './risk-level';

export type HeatMapCell = {
    probability: Probability;
    consequence: HazardConsequence;
};

type RiskHeatMapProps = {
    hazards: Hazard[];
    options: RiskMatrixOptions;
    /** Cell whose hazards are listed; null lists all of them. */
    selected: HeatMapCell | null;
    onSelect: (cell: HeatMapCell | null) => void;
};

/**
 * Probability × consequence, the highest probability on top, with the
 * hazards of each cell. Choosing a cell filters the hazards; choosing it
 * again clears the filter.
 */
export default function RiskHeatMap({
    hazards,
    options,
    selected,
    onSelect,
}: RiskHeatMapProps) {
    const labelOf = (list: { value: string; label: string }[], value: string) =>
        list.find((option) => option.value === value)?.label ?? value;

    return (
        <div className="grid grid-cols-[auto_repeat(3,minmax(0,1fr))] gap-1.5 text-sm">
            <div />
            {consequences.map((consequence) => (
                <div
                    key={consequence}
                    className="px-1 pb-1 text-center text-xs font-medium text-muted-foreground"
                >
                    {labelOf(options.consequences, consequence)}
                </div>
            ))}

            {[...probabilities].reverse().map((probability) => (
                <div key={probability} className="contents">
                    <div className="flex items-center pr-2 text-xs font-medium text-muted-foreground">
                        {labelOf(options.probabilities, probability)}
                    </div>
                    {consequences.map((consequence) => {
                        const level = assessRisk(probability, consequence);
                        const count = hazards.filter(
                            (hazard) =>
                                hazard.probability === probability &&
                                hazard.consequence === consequence,
                        ).length;
                        const isSelected =
                            selected?.probability === probability &&
                            selected?.consequence === consequence;

                        return (
                            <Button
                                variant="link"
                                key={consequence}
                                type="button"
                                onClick={() =>
                                    onSelect(
                                        isSelected
                                            ? null
                                            : { probability, consequence },
                                    )
                                }
                                aria-pressed={isSelected}
                                aria-label={`${labelOf(options.probabilities, probability)} y ${labelOf(options.consequences, consequence)}: ${labelOf(options.levels, level)}, ${count} peligros`}
                                className={cn(
                                    'h-auto min-h-16 flex-col gap-0 p-1 font-normal hover:no-underline',
                                    riskLevelClasses[level],
                                    'hover:ring-2 hover:ring-foreground/30',
                                    isSelected &&
                                        'ring-2 ring-foreground ring-offset-2 ring-offset-background',
                                    selected && !isSelected && 'opacity-50',
                                )}
                            >
                                <span className="text-2xl font-semibold tabular-nums">
                                    {count}
                                </span>
                                <span className="text-xs">
                                    {labelOf(options.levels, level)}
                                </span>
                            </Button>
                        );
                    })}
                </div>
            ))}

            <div />
            <div className="col-span-3 pt-1 text-center text-xs text-muted-foreground">
                Consecuencia →
            </div>
        </div>
    );
}
