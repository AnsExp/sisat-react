import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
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
import {
    formatBucket,
    formatRange,
} from '@/components/vulnerability-groups/date-range';
import { barEndTop } from '@/lib/chart-radius';
import type { AbsenceDashboardStats } from '@/types';
import { absenceColors } from './colors';

const granularityLabels = {
    month: 'mes a mes',
    quarter: 'por trimestre',
    year: 'por año',
};

/**
 * Days lost over the period, stacked by medical and other causes.
 */
export default function TrendChart({
    trend,
}: {
    trend: AbsenceDashboardStats['trend'];
}) {
    const data = trend.buckets.map((bucket) => ({
        label: formatBucket(bucket, trend.granularity),
        range: formatRange(bucket),
        medical_days: bucket.medical_days,
        other_days: bucket.other_days,
    }));

    return (
        <Card>
            <CardHeader>
                <CardTitle>Evolución</CardTitle>
                <CardDescription>
                    Días perdidos {granularityLabels[trend.granularity]}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={absenceColors}
                    className="aspect-auto h-80 w-full"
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
                        <ChartLegend content={<ChartLegendContent />} />
                        <Bar
                            dataKey="medical_days"
                            stackId="days"
                            fill="var(--color-medical_days)"
                            stroke="var(--background)"
                            strokeWidth={2}
                            maxBarSize={40}
                        />
                        <Bar
                            dataKey="other_days"
                            stackId="days"
                            fill="var(--color-other_days)"
                            stroke="var(--background)"
                            strokeWidth={2}
                            radius={barEndTop()}
                            maxBarSize={40}
                        />
                    </BarChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
