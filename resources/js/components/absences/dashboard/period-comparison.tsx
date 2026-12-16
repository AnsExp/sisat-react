import { CalendarX } from 'lucide-react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatRange } from '@/components/vulnerability-groups/date-range';
import PeriodComparisonChart from '@/components/vulnerability-groups/dashboard/period-comparison-chart';
import type { AbsenceDashboardPeriod } from '@/types';

type Summary = AbsenceDashboardPeriod['summary'];

const numberFormatter = new Intl.NumberFormat('es');
const rateFormatter = new Intl.NumberFormat('es', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});
const signedFormatter = new Intl.NumberFormat('es', {
    signDisplay: 'always',
    maximumFractionDigits: 2,
});

/** Rows of the comparison table. */
const metrics: {
    label: string;
    value: (summary: Summary) => number | null;
    format: (value: number) => string;
}[] = [
    {
        label: 'Ausencias',
        value: (summary) => summary.absences,
        format: numberFormatter.format,
    },
    {
        label: 'Empleados con ausencias',
        value: (summary) => summary.employees_absent,
        format: numberFormatter.format,
    },
    {
        label: 'Días perdidos',
        value: (summary) => summary.lost_days,
        format: numberFormatter.format,
    },
    {
        label: 'Días por causa médica',
        value: (summary) => summary.medical_days,
        format: numberFormatter.format,
    },
    {
        label: 'Tasa de ausentismo médico',
        value: (summary) => summary.medical_rate,
        format: (value) => `${rateFormatter.format(value)} %`,
    },
];

/**
 * Change against the first period. More absence is worse, so a rise is
 * shown in red and a fall in green.
 */
function Change({ value, base }: { value: number | null; base: number | null }) {
    if (value === null || base === null) {
        return null;
    }

    const change = Math.round((value - base) * 100) / 100;

    if (change === 0) {
        return <span className="text-muted-foreground">sin cambio</span>;
    }

    return (
        <span
            className={
                change > 0
                    ? 'text-red-600 dark:text-red-400'
                    : 'text-emerald-600 dark:text-emerald-400'
            }
        >
            {signedFormatter.format(change)}
        </span>
    );
}

function PeriodTile({
    period,
    first,
}: {
    period: AbsenceDashboardPeriod;
    first: AbsenceDashboardPeriod;
}) {
    return (
        <Card className="py-4">
            <CardContent className="flex items-start gap-3 px-4">
                <div className="rounded-lg bg-muted p-2 text-muted-foreground">
                    <CalendarX className="size-4" />
                </div>
                <div className="flex min-w-0 flex-col">
                    <span className="text-sm text-muted-foreground">
                        {formatRange(period)}
                    </span>
                    <span className="text-2xl font-semibold tabular-nums">
                        {numberFormatter.format(period.summary.lost_days)}
                        <span className="ml-1 text-sm font-normal text-muted-foreground">
                            días perdidos
                        </span>
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {period.summary.absences}{' '}
                        {period.summary.absences === 1
                            ? 'ausencia'
                            : 'ausencias'}
                        {period.key !== first.key && (
                            <>
                                {' · '}
                                <Change
                                    value={period.summary.lost_days}
                                    base={first.summary.lost_days}
                                />{' '}
                                días frente al primero
                            </>
                        )}
                    </span>
                </div>
            </CardContent>
        </Card>
    );
}

/**
 * The absenteeism of several periods side by side: days lost by period,
 * days by cause and the main figures with their change against the first
 * period.
 */
export default function PeriodComparison({
    periods,
}: {
    periods: AbsenceDashboardPeriod[];
}) {
    const [first] = periods;
    const causes = first.causes.map((cause) => ({
        name: cause.label,
        counts: Object.fromEntries(
            periods.map((period) => [
                period.key,
                period.causes.find((other) => other.cause === cause.cause)
                    ?.days ?? 0,
            ]),
        ),
    }));

    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {periods.map((period) => (
                    <PeriodTile key={period.key} period={period} first={first} />
                ))}
            </div>

            <div className="grid gap-4 xl:grid-cols-2">
                <PeriodComparisonChart
                    groups={causes}
                    periods={periods}
                    title="Días perdidos por causa"
                    labelWidth={150}
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Indicadores por periodo</CardTitle>
                        <CardDescription>
                            Cambio frente al primer periodo: en rojo si
                            aumenta el ausentismo, en verde si disminuye
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Indicador</TableHead>
                                    {periods.map((period) => (
                                        <TableHead
                                            key={period.key}
                                            className="text-right whitespace-nowrap"
                                        >
                                            {formatRange(period)}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {metrics.map((metric) => (
                                    <TableRow key={metric.label}>
                                        <TableCell className="font-medium whitespace-normal">
                                            {metric.label}
                                        </TableCell>
                                        {periods.map((period) => {
                                            const value = metric.value(
                                                period.summary,
                                            );

                                            return (
                                                <TableCell
                                                    key={period.key}
                                                    className="text-right tabular-nums"
                                                >
                                                    <div className="flex flex-col items-end">
                                                        <span>
                                                            {value === null
                                                                ? '—'
                                                                : metric.format(
                                                                      value,
                                                                  )}
                                                        </span>
                                                        {period.key !==
                                                            first.key && (
                                                            <span className="text-xs">
                                                                <Change
                                                                    value={
                                                                        value
                                                                    }
                                                                    base={metric.value(
                                                                        first.summary,
                                                                    )}
                                                                />
                                                            </span>
                                                        )}
                                                    </div>
                                                </TableCell>
                                            );
                                        })}
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
