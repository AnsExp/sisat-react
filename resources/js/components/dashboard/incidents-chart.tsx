import { Area, AreaChart, CartesianGrid, XAxis } from 'recharts';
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
import type { IncidentsItem } from '@/types';

const chartConfig = {
    incidents: { label: 'Accidentes', color: 'var(--chart-1)' },
    nearMisses: { label: 'Incidentes', color: 'var(--chart-4)' },
} satisfies ChartConfig;

type IncidentsChartProps = {
    data: IncidentsItem[];
    className?: string;
};

export default function IncidentsChart({
    data,
    className,
}: IncidentsChartProps) {
    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Accidentes e incidentes</CardTitle>
                <CardDescription>Últimos 6 meses</CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="aspect-auto h-64 w-full"
                >
                    <AreaChart
                        accessibilityLayer
                        data={data}
                        margin={{ left: 12, right: 12 }}
                    >
                        <CartesianGrid vertical={false} />
                        <XAxis
                            dataKey="month"
                            tickLine={false}
                            axisLine={false}
                            tickMargin={8}
                        />
                        <ChartTooltip
                            cursor={false}
                            content={<ChartTooltipContent indicator="dot" />}
                        />
                        <Area
                            dataKey="nearMisses"
                            type="natural"
                            fill="var(--color-nearMisses)"
                            fillOpacity={0.3}
                            stroke="var(--color-nearMisses)"
                        />
                        <Area
                            dataKey="incidents"
                            type="natural"
                            fill="var(--color-incidents)"
                            fillOpacity={0.4}
                            stroke="var(--color-incidents)"
                        />
                        <ChartLegend content={<ChartLegendContent />} />
                    </AreaChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
