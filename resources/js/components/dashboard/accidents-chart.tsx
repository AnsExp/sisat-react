import { useCan } from '@/hooks/use-can';
import { Link } from '@inertiajs/react';
import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    ChartContainer,
    ChartLegend,
    ChartLegendContent,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import {
    formatBucket,
    formatRange,
} from '@/components/vulnerability-groups/date-range';
import { barEndTop } from '@/lib/chart-radius';
import { cn } from '@/lib/utils';
import { activity as sisatActivity } from '@/routes/sisat';
import type { AccidentType, DashboardStats } from '@/types';

/** SISAT activity 5.a, where the accidents and incidents are registered. */
export const accidentsActivity = {
    module: 'workplace-accidents',
    activity: 'accident-investigation-procedure',
};

/**
 * Colors by type, checked with the dataviz palette validator (light and
 * dark, all pairs). Orange and teal are below 3:1 on the light surface, so
 * the totals are also written under the title.
 */
const typeColors: Record<AccidentType, string> = {
    accident_with_leave: 'var(--series-1)',
    accident_without_leave: 'var(--series-6)',
    incident: 'var(--series-2)',
};

type AccidentsChartProps = {
    accidents: DashboardStats['accidents'];
    className?: string;
};

/**
 * Accidents and incidents of the last twelve months by type, as stacked
 * bars, from the cases of SISAT 5.a.
 */
export default function AccidentsChart({
    accidents,
    className,
}: AccidentsChartProps) {
    const can = useCan();
    const config = Object.fromEntries(
        accidents.types.map((type) => [
            type.key,
            { label: type.label, color: typeColors[type.key] },
        ]),
    ) satisfies ChartConfig;
    const data = accidents.months.map((month) => ({
        label: formatBucket(month, 'month'),
        range: formatRange(month),
        ...month.counts,
    }));
    const total = data.reduce(
        (sum, month) =>
            sum +
            accidents.types.reduce(
                (monthSum, type) => monthSum + month[type.key],
                0,
            ),
        0,
    );
    const lastType = accidents.types[accidents.types.length - 1]?.key;

    return (
        <Card className={cn(className)}>
            <CardHeader className="flex-row items-start justify-between gap-4">
                <div className="grid gap-1.5">
                    <CardTitle>Accidentes e incidentes</CardTitle>
                    <CardDescription>
                        Últimos 12 meses ·{' '}
                        {accidents.types
                            .map(
                                (type) =>
                                    `${type.label}: ${String(data.reduce((sum, month) => sum + month[type.key], 0))}`,
                            )
                            .join(' · ')}
                    </CardDescription>
                </div>
                {can('read.sisat') && (
                    <div className="shrink-0">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={sisatActivity(accidentsActivity)}>
                                {can('update.sisat-security')
                                    ? 'Registrar'
                                    : 'Ver'}
                            </Link>
                        </Button>
                    </div>
                )}
            </CardHeader>
            <CardContent>
                {total === 0 ? (
                    <Empty className="p-6 md:p-6">
                        <EmptyDescription>
                            No hay accidentes ni incidentes registrados en los
                            últimos 12 meses.
                        </EmptyDescription>
                    </Empty>
                ) : (
                    <ChartContainer
                        config={config}
                        className="aspect-auto h-72 w-full"
                    >
                        <BarChart
                            data={data}
                            margin={{ left: 0, right: 16, top: 8 }}
                            accessibilityLayer
                        >
                            <CartesianGrid vertical={false} />
                            <XAxis
                                dataKey="label"
                                tickLine={false}
                                axisLine={false}
                                minTickGap={16}
                            />
                            <YAxis
                                allowDecimals={false}
                                tickLine={false}
                                axisLine={false}
                                width={28}
                            />
                            <ChartTooltip
                                cursor={{ fillOpacity: 0.4 }}
                                content={
                                    <ChartTooltipContent
                                        labelFormatter={(_, payload) =>
                                            payload?.[0]?.payload?.range ?? ''
                                        }
                                    />
                                }
                            />
                            <ChartLegend content={<ChartLegendContent />} />
                            {accidents.types.map((type) => (
                                <Bar
                                    key={type.key}
                                    dataKey={type.key}
                                    stackId="cases"
                                    fill={`var(--color-${type.key})`}
                                    stroke="var(--background)"
                                    strokeWidth={2}
                                    radius={
                                        type.key === lastType
                                            ? barEndTop()
                                            : undefined
                                    }
                                    maxBarSize={32}
                                />
                            ))}
                        </BarChart>
                    </ChartContainer>
                )}
            </CardContent>
        </Card>
    );
}
