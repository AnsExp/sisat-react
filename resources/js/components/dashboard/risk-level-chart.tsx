import { Cell, Label, Pie, PieChart } from 'recharts';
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
import type { RiskLevelItem } from '@/types';

const chartConfig = {
    employees: { label: 'Empleados' },
    low: { label: 'Bajo', color: 'var(--chart-2)' },
    medium: { label: 'Medio', color: 'var(--chart-4)' },
    high: { label: 'Alto', color: 'var(--chart-1)' },
} satisfies ChartConfig;

type RiskLevelChartProps = {
    data: RiskLevelItem[];
    className?: string;
};

export default function RiskLevelChart({
    data,
    className,
}: RiskLevelChartProps) {
    const totalEmployees = data.reduce(
        (total, item) => total + item.employees,
        0,
    );

    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Empleados por nivel de riesgo</CardTitle>
                <CardDescription>Según el puesto de trabajo</CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="mx-auto aspect-square h-72"
                >
                    <PieChart>
                        <ChartTooltip
                            cursor={false}
                            content={
                                <ChartTooltipContent
                                    nameKey="level"
                                    hideLabel
                                />
                            }
                        />
                        <Pie
                            data={data}
                            dataKey="employees"
                            nameKey="level"
                            innerRadius={60}
                            strokeWidth={4}
                        >
                            {data.map((item) => (
                                <Cell
                                    key={item.level}
                                    fill={`var(--color-${item.level})`}
                                />
                            ))}
                            <Label
                                content={({ viewBox }) => {
                                    if (
                                        !viewBox ||
                                        !('cx' in viewBox) ||
                                        !('cy' in viewBox)
                                    ) {
                                        return null;
                                    }

                                    return (
                                        <text
                                            x={viewBox.cx}
                                            y={viewBox.cy}
                                            textAnchor="middle"
                                            dominantBaseline="middle"
                                        >
                                            <tspan
                                                x={viewBox.cx}
                                                y={viewBox.cy}
                                                className="fill-foreground text-3xl font-semibold"
                                            >
                                                {totalEmployees}
                                            </tspan>
                                            <tspan
                                                x={viewBox.cx}
                                                y={(viewBox.cy ?? 0) + 24}
                                                className="fill-muted-foreground text-sm"
                                            >
                                                Empleados
                                            </tspan>
                                        </text>
                                    );
                                }}
                            />
                        </Pie>
                        <ChartLegend
                            content={<ChartLegendContent nameKey="level" />}
                        />
                    </PieChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
