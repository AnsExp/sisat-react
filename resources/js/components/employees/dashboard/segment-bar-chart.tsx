import { Bar, BarChart, Cell, LabelList, XAxis, YAxis } from 'recharts';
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
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { barEndRight, barEndTop } from '@/lib/chart-radius';
import { cn } from '@/lib/utils';
import type { DashboardSegment } from '@/types';

const chartConfig = {
    employees: { label: 'Empleados', color: 'var(--chart-1)' },
} satisfies ChartConfig;

const horizontalRowHeight = 36;

type SegmentBarChartProps<TSegment extends DashboardSegment> = {
    title: string;
    description: string;
    segments: TSegment[];
    /**
     * horizontal: one row per segment, for long names (areas, positions).
     * vertical: one column per segment, for ordered groups (age).
     */
    layout?: 'horizontal' | 'vertical';
    /** Key of the segment selected as a filter; the others are dimmed. */
    activeKey?: string | null;
    /** Called when a bar is clicked, to filter by that segment. */
    onSelect?: (segment: TSegment) => void;
    /** Segments that can not be used as a filter (e.g. "Otros"). */
    isSelectable?: (segment: TSegment) => boolean;
    emptyMessage?: string;
    className?: string;
};

/**
 * Bars with the employees of each segment. Clicking a bar filters the whole
 * dashboard by it; clicking the selected bar again removes the filter.
 */
export default function SegmentBarChart<TSegment extends DashboardSegment>({
    title,
    description,
    segments,
    layout = 'horizontal',
    activeKey = null,
    onSelect,
    isSelectable = () => true,
    emptyMessage = 'No hay datos para mostrar.',
    className,
}: SegmentBarChartProps<TSegment>) {
    const total = segments.reduce((sum, segment) => sum + segment.employees, 0);
    const isHorizontal = layout === 'horizontal';

    const handleClick = (segment: TSegment) => {
        if (onSelect && isSelectable(segment)) {
            onSelect(segment);
        }
    };

    return (
        <Card className={cn('gap-4', className)}>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>
                    {description}
                    {onSelect && segments.length > 0 && (
                        <span className="block text-xs">
                            Haz clic en una barra para filtrar por ella.
                        </span>
                    )}
                </CardDescription>
            </CardHeader>
            <CardContent>
                {segments.length === 0 ? (
                    <Empty className="border p-6 md:p-6">
                        <EmptyDescription>{emptyMessage}</EmptyDescription>
                    </Empty>
                ) : (
                    <ChartContainer
                        config={chartConfig}
                        className={cn(
                            'w-full',
                            isHorizontal ? 'aspect-auto' : 'aspect-auto h-64',
                        )}
                        style={
                            isHorizontal
                                ? {
                                      height:
                                          segments.length *
                                              horizontalRowHeight +
                                          8,
                                  }
                                : undefined
                        }
                    >
                        <BarChart
                            data={segments}
                            layout={isHorizontal ? 'vertical' : 'horizontal'}
                            margin={
                                isHorizontal
                                    ? { left: 0, right: 48 }
                                    : { top: 24, left: 0, right: 0 }
                            }
                            barCategoryGap={isHorizontal ? 6 : 12}
                        >
                            {isHorizontal ? (
                                <>
                                    <XAxis
                                        type="number"
                                        dataKey="employees"
                                        hide
                                    />
                                    <YAxis
                                        type="category"
                                        dataKey="label"
                                        width={150}
                                        tickLine={false}
                                        axisLine={false}
                                        tickMargin={8}
                                        tick={{ fontSize: 12 }}
                                    />
                                </>
                            ) : (
                                <>
                                    <XAxis
                                        type="category"
                                        dataKey="label"
                                        tickLine={false}
                                        axisLine={false}
                                        tickMargin={8}
                                        tick={{ fontSize: 12 }}
                                    />
                                    <YAxis
                                        type="number"
                                        dataKey="employees"
                                        hide
                                    />
                                </>
                            )}
                            <ChartTooltip
                                cursor={{ fill: 'var(--muted)', opacity: 0.5 }}
                                content={
                                    <ChartTooltipContent
                                        formatter={(value) => (
                                            <div className="flex w-full items-center justify-between gap-4">
                                                <span className="text-muted-foreground">
                                                    Empleados
                                                </span>
                                                <span className="font-mono font-medium tabular-nums">
                                                    {value}
                                                    {total > 0 && (
                                                        <span className="ml-1.5 text-muted-foreground">
                                                            (
                                                            {Math.round(
                                                                (Number(value) /
                                                                    total) *
                                                                    100,
                                                            )}
                                                            %)
                                                        </span>
                                                    )}
                                                </span>
                                            </div>
                                        )}
                                    />
                                }
                            />
                            <Bar
                                dataKey="employees"
                                fill="var(--color-employees)"
                                radius={
                                    isHorizontal ? barEndRight() : barEndTop()
                                }
                                maxBarSize={isHorizontal ? 22 : 48}
                                onClick={(entry) =>
                                    handleClick(entry.payload as TSegment)
                                }
                            >
                                {segments.map((segment) => (
                                    <Cell
                                        key={segment.key}
                                        fillOpacity={
                                            activeKey === null ||
                                            activeKey === segment.key
                                                ? 1
                                                : 0.3
                                        }
                                        cursor={
                                            onSelect && isSelectable(segment)
                                                ? 'pointer'
                                                : 'default'
                                        }
                                    />
                                ))}
                                <LabelList
                                    dataKey="employees"
                                    position={isHorizontal ? 'right' : 'top'}
                                    offset={8}
                                    className="fill-foreground text-xs tabular-nums"
                                />
                            </Bar>
                        </BarChart>
                    </ChartContainer>
                )}
            </CardContent>
        </Card>
    );
}
