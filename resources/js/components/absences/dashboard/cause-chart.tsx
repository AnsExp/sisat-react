import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    LabelList,
    XAxis,
    YAxis,
} from 'recharts';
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
import { barEndRight } from '@/lib/chart-radius';
import type { AbsenceDashboardStats } from '@/types';
import { absenceColors } from './colors';

const rowHeight = 32;

/**
 * Days lost by each cause, as horizontal bars (the names are long), colored
 * by whether the cause is medical.
 */
export default function CauseChart({
    causes,
}: {
    causes: AbsenceDashboardStats['causes'];
}) {
    const data = causes.map((cause) => ({
        name: cause.label,
        days: cause.days,
        absences: cause.absences,
        series: cause.is_medical ? 'medical_days' : 'other_days',
    }));

    return (
        <Card>
            <CardHeader>
                <CardTitle>Días perdidos por causa</CardTitle>
                <CardDescription>
                    Días calendario de las ausencias dentro del periodo
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                <ChartContainer
                    config={absenceColors}
                    className="aspect-auto w-full"
                    style={{ height: data.length * rowHeight + 40 }}
                >
                    <BarChart
                        data={data}
                        layout="vertical"
                        margin={{ left: 8, right: 40 }}
                        barCategoryGap={6}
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
                            dataKey="name"
                            width={160}
                            tickLine={false}
                            axisLine={false}
                        />
                        <ChartTooltip
                            cursor={{ fillOpacity: 0.4 }}
                            content={
                                <ChartTooltipContent
                                    hideIndicator
                                    formatter={(value, _, item) =>
                                        `${String(value)} días · ${String(item.payload.absences)} ausencias`
                                    }
                                />
                            }
                        />
                        <Bar
                            dataKey="days"
                            radius={barEndRight()}
                            maxBarSize={22}
                        >
                            {data.map((row) => (
                                <Cell
                                    key={row.name}
                                    fill={`var(--color-${row.series})`}
                                />
                            ))}
                            <LabelList
                                dataKey="days"
                                position="right"
                                className="fill-foreground tabular-nums"
                                fontSize={12}
                            />
                        </Bar>
                    </BarChart>
                </ChartContainer>
                <div className="flex flex-wrap gap-4 text-xs text-muted-foreground">
                    {Object.entries(absenceColors).map(([key, color]) => (
                        <span key={key} className="flex items-center gap-1.5">
                            <span
                                className="size-2.5 rounded-xs"
                                style={{ background: `var(--color-${key})` }}
                            />
                            {color.label}
                        </span>
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}
