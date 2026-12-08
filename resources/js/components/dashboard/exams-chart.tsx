import { Bar, BarChart, CartesianGrid, XAxis } from 'recharts';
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
import { cn } from '@/lib/utils';
import type { ExamsItem } from '@/types';

const chartConfig = {
    done: { label: 'Realizados', color: 'var(--chart-2)' },
    pending: { label: 'Pendientes', color: 'var(--chart-5)' },
} satisfies ChartConfig;

type ExamsChartProps = {
    data: ExamsItem[];
    className?: string;
};

export default function ExamsChart({ data, className }: ExamsChartProps) {
    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Exámenes ocupacionales</CardTitle>
                <CardDescription>
                    Realizados vs. pendientes por tipo
                </CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="aspect-auto h-64 w-full"
                >
                    <BarChart accessibilityLayer data={data}>
                        <CartesianGrid vertical={false} />
                        <XAxis
                            dataKey="type"
                            tickLine={false}
                            axisLine={false}
                            tickMargin={8}
                        />
                        <ChartTooltip
                            cursor={false}
                            content={<ChartTooltipContent />}
                        />
                        <ChartLegend content={<ChartLegendContent />} />
                        <Bar
                            dataKey="done"
                            stackId="exams"
                            fill="var(--color-done)"
                            radius={[0, 0, 4, 4]}
                        />
                        <Bar
                            dataKey="pending"
                            stackId="exams"
                            fill="var(--color-pending)"
                            radius={[4, 4, 0, 0]}
                        />
                    </BarChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
