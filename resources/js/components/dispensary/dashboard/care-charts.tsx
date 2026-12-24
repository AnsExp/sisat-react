import {
    Bar,
    BarChart,
    CartesianGrid,
    LabelList,
    XAxis,
    YAxis,
} from 'recharts';
import { absenceColors } from '@/components/absences/dashboard/colors';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import {
    formatBucket,
    formatRange,
} from '@/components/vulnerability-groups/date-range';
import { barEndRight, barEndTop } from '@/lib/chart-radius';
import type { DispensaryDashboardStats } from '@/types';

/** One series: the validated blue of the absences dashboard. */
const chartConfig = {
    cares: { label: 'Atenciones', color: absenceColors.medical_days.color },
} satisfies ChartConfig;

const rowHeight = 40;

const granularityLabels = {
    day: 'día a día',
    month: 'mes a mes',
    quarter: 'por trimestre',
    year: 'por año',
};

/** Cares over the period. */
export function CareTrendChart({
    trend,
}: {
    trend: DispensaryDashboardStats['trend'];
}) {
    const data = trend.buckets.map((bucket) => ({
        label: formatBucket(bucket, trend.granularity),
        range: formatRange(bucket),
        cares: bucket.cares,
    }));

    return (
        <Card>
            <CardHeader>
                <CardTitle>Evolución</CardTitle>
                <CardDescription>
                    Atenciones {granularityLabels[trend.granularity]}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="aspect-auto h-64 w-full"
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
                            width={32}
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
                        <Bar
                            dataKey="cares"
                            fill="var(--color-cares)"
                            radius={barEndTop()}
                            maxBarSize={40}
                        />
                    </BarChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}

/** Cares of each option, as horizontal bars (the names are long). */
export function CareBreakdownChart({
    title,
    description,
    rows,
}: {
    title: string;
    description: string;
    rows: { value: string; label: string; cares: number }[];
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="aspect-auto w-full"
                    style={{ height: rows.length * rowHeight + 40 }}
                >
                    <BarChart
                        data={rows}
                        layout="vertical"
                        margin={{ left: 8, right: 40 }}
                        barCategoryGap={8}
                        accessibilityLayer
                    >
                        <CartesianGrid horizontal={false} />
                        <XAxis
                            type="number"
                            allowDecimals={false}
                            tickLine={false}
                            axisLine={false}
                        />
                        <YAxis
                            type="category"
                            dataKey="label"
                            width={180}
                            tickLine={false}
                            axisLine={false}
                        />
                        <ChartTooltip
                            cursor={{ fillOpacity: 0.4 }}
                            content={<ChartTooltipContent />}
                        />
                        <Bar
                            dataKey="cares"
                            fill="var(--color-cares)"
                            radius={barEndRight()}
                            maxBarSize={22}
                        >
                            <LabelList
                                dataKey="cares"
                                position="right"
                                className="fill-foreground tabular-nums"
                                fontSize={12}
                            />
                        </Bar>
                    </BarChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
