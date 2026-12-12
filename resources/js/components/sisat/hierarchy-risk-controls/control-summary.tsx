import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { ControlOptions, ControlPlan } from './types';

/** The first levels act on the hazard; the rest, on the worker. */
const UPPER_LEVELS = 3;

/** Indicators of the plan and its measures per level of the hierarchy. */
export default function ControlSummary({
    plan,
    hierarchy,
}: {
    plan: ControlPlan;
    hierarchy: ControlOptions['hierarchy'];
}) {
    const { totals } = plan;

    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-3">
                <Indicator
                    label="Medidas implementadas"
                    value={totals.implemented}
                    total={totals.measures}
                    hint="Del total de medidas"
                />
                <Indicator
                    label="Implementadas en plazo"
                    value={totals.on_time}
                    total={totals.due}
                    hint="De las medidas cuyo plazo ya llegó"
                />
                <Indicator
                    label="En niveles superiores"
                    value={totals.upper}
                    total={totals.implemented}
                    hint="Eliminación, sustitución o ingeniería, de las implementadas"
                />
            </div>

            <Card className="py-4">
                <CardContent className="px-4">
                    <p className="mb-3 text-sm font-medium">
                        Medidas por nivel de la jerarquía
                    </p>
                    <ol className="grid grid-cols-2 gap-2 sm:grid-cols-5">
                        {hierarchy.map(({ value, label }, index) => (
                            <li
                                key={value}
                                className={cn(
                                    'flex flex-col items-center rounded-md border px-2 py-3 text-center',
                                    index < UPPER_LEVELS
                                        ? 'border-emerald-500/40 bg-emerald-500/10'
                                        : 'border-amber-500/40 bg-amber-500/10',
                                )}
                            >
                                <span className="text-2xl font-semibold tabular-nums">
                                    {plan.by_hierarchy[value]}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {index + 1}. {label}
                                </span>
                            </li>
                        ))}
                    </ol>
                </CardContent>
            </Card>
        </div>
    );
}

function Indicator({
    label,
    value,
    total,
    hint,
}: {
    label: string;
    value: number;
    total: number;
    hint: string;
}) {
    return (
        <Card className="py-4">
            <CardContent className="flex flex-col px-4">
                <span className="text-sm text-muted-foreground">{label}</span>
                <span className="text-2xl font-semibold tabular-nums">
                    {total > 0 ? `${Math.round((value / total) * 100)} %` : '—'}
                </span>
                <span className="text-sm tabular-nums">
                    {value} de {total}
                </span>
                <span className="text-xs text-muted-foreground">{hint}</span>
            </CardContent>
        </Card>
    );
}
