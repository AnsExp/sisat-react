import { BadgeCheck, CircleAlert, Clock, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { DiagnosisStats as Stats } from './types';

type Indicator = {
    label: string;
    value: number;
    hint: string;
    icon: LucideIcon;
    valueClassName: string;
    iconClassName: string;
};

/** Color of the coverage bar: green from 80 %, amber from 50 %, else red. */
function coverageColor(coverage: number): string {
    if (coverage >= 80) {
        return 'bg-emerald-500';
    }

    return coverage >= 50 ? 'bg-amber-500' : 'bg-red-500';
}

/**
 * Indicators of the general diagnosis and the coverage of the employees
 * considered.
 */
export default function DiagnosisStats({ stats }: { stats: Stats }) {
    const coverage =
        stats.considered > 0
            ? Math.round((stats.diagnosed / stats.considered) * 100)
            : 0;
    const withdrawn =
        stats.withdrawn > 0
            ? ` · ${stats.withdrawn} ${stats.withdrawn === 1 ? 'retirado' : 'retirados'}`
            : '';

    const indicators: Indicator[] = [
        {
            label: 'Considerados',
            value: stats.considered,
            hint: `De ${stats.total} registrados${withdrawn}`,
            icon: Users,
            valueClassName: '',
            iconClassName: 'text-muted-foreground',
        },
        {
            label: 'Diagnosticados',
            value: stats.diagnosed,
            hint: 'Examen de hace menos de un año',
            icon: BadgeCheck,
            valueClassName: 'text-emerald-600 dark:text-emerald-400',
            iconClassName: 'text-emerald-500',
        },
        {
            label: 'Sin diagnosticar',
            value: stats.undiagnosed,
            hint: 'Sin examen o con examen vencido',
            icon: CircleAlert,
            valueClassName: 'text-red-600 dark:text-red-400',
            iconClassName: 'text-red-500',
        },
        {
            label: 'Por vencer',
            value: stats.expiring,
            hint: 'Vence en los próximos 30 días',
            icon: Clock,
            valueClassName: 'text-amber-600 dark:text-amber-400',
            iconClassName: 'text-amber-500',
        },
    ];

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <div className="grid grid-cols-2 lg:grid-cols-4 lg:divide-x">
                {indicators.map(({ icon: Icon, ...indicator }) => (
                    <div
                        key={indicator.label}
                        className="flex items-center gap-3 px-4 py-3"
                        title={indicator.hint}
                    >
                        <Icon
                            className={cn(
                                'size-5 shrink-0',
                                indicator.iconClassName,
                            )}
                        />
                        <div className="min-w-0">
                            <p
                                className={cn(
                                    'text-xl leading-tight font-bold tabular-nums',
                                    indicator.valueClassName,
                                )}
                            >
                                {indicator.value}
                            </p>
                            <p className="truncate text-xs text-muted-foreground">
                                {indicator.label}
                            </p>
                        </div>
                    </div>
                ))}
            </div>
            <div className="flex items-center gap-3 border-t px-4 py-2.5">
                <span className="shrink-0 text-xs text-muted-foreground">
                    Cobertura
                </span>
                <div
                    role="progressbar"
                    aria-valuenow={coverage}
                    aria-valuemin={0}
                    aria-valuemax={100}
                    className="h-1.5 w-full overflow-hidden rounded-full bg-muted"
                >
                    <div
                        className={cn(
                            'h-full rounded-full transition-all',
                            coverageColor(coverage),
                        )}
                        style={{ width: `${coverage}%` }}
                    />
                </div>
                <span className="shrink-0 text-sm font-semibold tabular-nums">
                    {coverage}%
                </span>
            </div>
        </Card>
    );
}
