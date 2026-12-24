import { Bar, BarChart, LabelList, XAxis, YAxis } from 'recharts';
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
import type { Workspace } from '@/types';

const chartConfig = {
    employees: { label: 'Empleados', color: 'var(--chart-1)' },
} satisfies ChartConfig;

const barRowHeight = 44;

type WorkspaceEmployeesChartProps = {
    workspaces: Workspace[];
};

/**
 * Horizontal bars with the employees of each workspace, largest first.
 */
export default function WorkspaceEmployeesChart({
    workspaces,
}: WorkspaceEmployeesChartProps) {
    const data = workspaces
        .map((workspace) => ({
            name: workspace.name,
            employees: workspace.employees_count ?? 0,
        }))
        .sort((a, b) => b.employees - a.employees);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Empleados por área</CardTitle>
                <CardDescription>
                    Distribución del personal entre las áreas de trabajo
                </CardDescription>
            </CardHeader>
            <CardContent>
                <ChartContainer
                    config={chartConfig}
                    className="aspect-auto w-full"
                    style={{ height: data.length * barRowHeight + 16 }}
                >
                    <BarChart
                        data={data}
                        layout="vertical"
                        margin={{ left: 0, right: 40 }}
                        barCategoryGap={8}
                    >
                        <XAxis type="number" dataKey="employees" hide />
                        <YAxis
                            type="category"
                            dataKey="name"
                            width={140}
                            tickLine={false}
                            axisLine={false}
                            tickMargin={8}
                            tick={{ fontSize: 12 }}
                        />
                        <ChartTooltip
                            cursor={{ fill: 'var(--muted)', opacity: 0.5 }}
                            content={<ChartTooltipContent />}
                        />
                        <Bar
                            dataKey="employees"
                            fill="var(--color-employees)"
                            radius={barEndRight()}
                            maxBarSize={24}
                            activeBar={{ opacity: 0.85 }}
                        >
                            <LabelList
                                dataKey="employees"
                                position="right"
                                offset={8}
                                className="fill-foreground text-xs tabular-nums"
                            />
                        </Bar>
                    </BarChart>
                </ChartContainer>
            </CardContent>
        </Card>
    );
}
