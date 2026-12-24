import {
    Bar,
    BarChart,
    CartesianGrid,
    LabelList,
    XAxis,
    YAxis,
} from 'recharts';
import { formatPercentage } from '@/components/sisat/compliance-status';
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
import { barEndRight } from '@/lib/chart-radius';
import { cn } from '@/lib/utils';
import type { ModuleCompliance } from '@/types';

const chartConfig = {
    progress: { label: 'Cumplimiento', color: 'var(--chart-2)' },
} satisfies ChartConfig;

const rowHeight = 40;

type ModuleProgressChartProps = {
    modules: ModuleCompliance[];
    /** Called with the clicked module, e.g. to scroll to its card. */
    onSelect?: (module: ModuleCompliance) => void;
    className?: string;
};

/**
 * Compliance of each module on a common 0-100 % scale.
 */
export default function ModuleProgressChart({
    modules,
    onSelect,
    className,
}: ModuleProgressChartProps) {
    return (
        <Card className={cn('gap-4', className)}>
            <CardHeader>
                <CardTitle>Cumplimiento por módulo</CardTitle>
                <CardDescription>
                    Promedio del avance de las actividades que aplican a la
                    empresa.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="aspect-auto w-full"
                    style={{ height: modules.length * rowHeight + 32 }}
                >
                    <BarChart
                        data={modules}
                        layout="vertical"
                        margin={{ left: 0, right: 56 }}
                        barCategoryGap={8}
                    >
                        <CartesianGrid horizontal={false} />
                        <XAxis
                            type="number"
                            domain={[0, 100]}
                            ticks={[0, 25, 50, 75, 100]}
                            tickLine={false}
                            axisLine={false}
                            tickFormatter={(value) => `${value}%`}
                        />
                        <YAxis
                            type="category"
                            dataKey="name"
                            width={170}
                            tickLine={false}
                            axisLine={false}
                            tick={{ fontSize: 12 }}
                        />
                        <ChartTooltip
                            cursor={{ fill: 'var(--muted)', opacity: 0.5 }}
                            content={
                                <ChartTooltipContent
                                    formatter={(value, _name, item) => (
                                        <div className="flex w-full flex-col gap-0.5">
                                            <span className="font-mono font-medium tabular-nums">
                                                {formatPercentage(
                                                    Number(value),
                                                )}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {item.payload.completed} de{' '}
                                                {item.payload.activities.length}{' '}
                                                actividades completadas
                                            </span>
                                        </div>
                                    )}
                                />
                            }
                        />
                        <Bar
                            dataKey="progress"
                            fill="var(--color-progress)"
                            radius={barEndRight()}
                            maxBarSize={22}
                            cursor={onSelect ? 'pointer' : undefined}
                            onClick={(entry) =>
                                onSelect?.(entry.payload as ModuleCompliance)
                            }
                        >
                            <LabelList
                                dataKey="progress"
                                position="right"
                                offset={8}
                                formatter={(value: unknown) =>
                                    formatPercentage(Number(value))
                                }
                                className="fill-foreground text-xs tabular-nums"
                            />
                        </Bar>
                    </BarChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
