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
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import { cn } from '@/lib/utils';
import type { ModuleComplianceItem } from '@/types';

const chartConfig = {
    completed: { label: 'Cumplimiento (%)', color: 'var(--chart-2)' },
} satisfies ChartConfig;

type ModuleComplianceChartProps = {
    data: ModuleComplianceItem[];
    className?: string;
};

export default function ModuleComplianceChart({
    data,
    className,
}: ModuleComplianceChartProps) {
    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Cumplimiento por módulo</CardTitle>
                <CardDescription>
                    Porcentaje de actividades SISAT completadas
                </CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="aspect-auto h-72 w-full"
                >
                    <BarChart
                        accessibilityLayer
                        data={data}
                        layout="vertical"
                        margin={{ left: 16 }}
                    >
                        <CartesianGrid horizontal={false} />
                        <XAxis
                            type="number"
                            domain={[0, 100]}
                            tickLine={false}
                            axisLine={false}
                            tickFormatter={(value) => `${value}%`}
                        />
                        <YAxis
                            dataKey="module"
                            type="category"
                            tickLine={false}
                            axisLine={false}
                            width={110}
                        />
                        <ChartTooltip
                            cursor={false}
                            content={<ChartTooltipContent />}
                        />
                        <Bar
                            dataKey="completed"
                            fill="var(--color-completed)"
                            radius={4}
                        />
                    </BarChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
