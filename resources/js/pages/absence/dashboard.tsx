import { Deferred, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { List } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import CauseChart from '@/components/absences/dashboard/cause-chart';
import PeriodComparison from '@/components/absences/dashboard/period-comparison';
import TrendChart from '@/components/absences/dashboard/trend-chart';
import Heading from '@/components/heading';
import PeriodsForm from '@/components/periods-form';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatRange } from '@/components/vulnerability-groups/date-range';
import { cn } from '@/lib/utils';
import {
    dashboard as absencesDashboard,
    employee as absencesOfEmployee,
    index as absencesIndex,
} from '@/routes/absences';
import type { AbsenceComparisonStats, DateRange } from '@/types';

type DashboardProps = {
    filters: { periods: DateRange[] };
    maxPeriods: number;
    stats?: AbsenceComparisonStats;
};

const rateFormatter = new Intl.NumberFormat('es', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function StatTile({
    label,
    value,
    detail,
}: {
    label: string;
    value: string;
    detail: string;
}) {
    return (
        <Card className="py-4">
            <CardContent className="flex flex-col px-4">
                <span className="text-sm text-muted-foreground">{label}</span>
                <span className="text-2xl font-semibold tabular-nums">
                    {value}
                </span>
                <span className="text-xs text-muted-foreground">{detail}</span>
            </CardContent>
        </Card>
    );
}

function RankingCard({
    title,
    description,
    isEmpty,
    head,
    children,
}: {
    title: string;
    description: string;
    isEmpty: boolean;
    head: ReactNode;
    children: ReactNode;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent>
                {isEmpty ? (
                    <p className="py-6 text-center text-sm text-muted-foreground">
                        Sin ausencias en el periodo.
                    </p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>{head}</TableRow>
                        </TableHeader>
                        <TableBody>{children}</TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}

function DashboardSkeleton() {
    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {Array.from({ length: 4 }, (_, index) => (
                    <Skeleton key={index} className="h-24 rounded-xl" />
                ))}
            </div>
            <div className="grid gap-4 xl:grid-cols-2">
                <Skeleton className="h-96 rounded-xl" />
                <Skeleton className="h-96 rounded-xl" />
            </div>
            <Skeleton className="h-64 rounded-xl" />
        </div>
    );
}

/**
 * Absenteeism of the company in one or more periods: with several, how
 * they compare; then, for the most recent one, days lost by cause and over
 * time, and the areas, employees and diagnoses with more days lost.
 */
export default function Dashboard({
    filters,
    maxPeriods,
    stats,
}: DashboardProps) {
    const [periods, setPeriods] = useState<DateRange[]>(filters.periods);
    const [isRefreshing, setIsRefreshing] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Ausentismo', href: absencesIndex() },
            { title: 'Dashboard', href: absencesDashboard() },
        ],
    });

    const isDirty = JSON.stringify(periods) !== JSON.stringify(filters.periods);

    const apply = () => {
        router.get(
            absencesDashboard().url,
            { periods },
            {
                only: ['stats', 'filters'],
                queryStringArrayFormat: 'indices',
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setIsRefreshing(true),
                onFinish: () => setIsRefreshing(false),
                onSuccess: (page) =>
                    setPeriods(
                        (page.props.filters as DashboardProps['filters'])
                            .periods,
                    ),
            },
        );
    };

    const detail = stats?.detail;
    const detailPeriod = stats?.periods[stats.periods.length - 1];

    return (
        <>
            <Head title="Dashboard de ausentismo" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Dashboard de ausentismo"
                        description="Días que los empleados de la empresa no trabajaron en el periodo."
                    />
                    <Button variant="outline" asChild>
                        <Link href={absencesIndex()}>
                            <List />
                            Ver ausencias
                        </Link>
                    </Button>
                </div>

                <PeriodsForm
                    periods={periods}
                    onChange={setPeriods}
                    onSubmit={apply}
                    maxPeriods={maxPeriods}
                    isDirty={isDirty}
                    isRefreshing={isRefreshing}
                />

                <Deferred data="stats" fallback={<DashboardSkeleton />}>
                    {stats && detail && detailPeriod && (
                        <div
                            className={cn(
                                'flex flex-col gap-4 transition-opacity',
                                isRefreshing && 'opacity-50',
                            )}
                            aria-busy={isRefreshing}
                        >
                            {stats.periods.length > 1 && (
                                <>
                                    <PeriodComparison periods={stats.periods} />
                                    <h2 className="mt-2 text-lg font-semibold tracking-tight">
                                        Detalle del periodo más reciente ·{' '}
                                        {formatRange(detailPeriod)}
                                    </h2>
                                </>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                <StatTile
                                    label="Ausencias"
                                    value={String(detail.summary.absences)}
                                    detail={`${detail.summary.employees_absent} de ${detail.summary.employees_total} empleados con alguna ausencia`}
                                />
                                <StatTile
                                    label="Días perdidos"
                                    value={String(detail.summary.lost_days)}
                                    detail={`En ${formatRange(detailPeriod)}`}
                                />
                                <StatTile
                                    label="Días por causa médica"
                                    value={String(detail.summary.medical_days)}
                                    detail="Enfermedad común, accidente de trabajo y enfermedad profesional"
                                />
                                <StatTile
                                    label="Tasa de ausentismo médico"
                                    value={
                                        detail.summary.medical_rate === null
                                            ? '—'
                                            : `${rateFormatter.format(detail.summary.medical_rate)} %`
                                    }
                                    detail={`Días médicos ÷ (${detail.summary.employees_total} empleados × ${detail.summary.period_days} días) × 100`}
                                />
                            </div>

                            <div className="grid gap-4 xl:grid-cols-2">
                                <CauseChart causes={detail.causes} />
                                <TrendChart trend={detail.trend} />
                            </div>

                            <div className="grid gap-4 xl:grid-cols-3">
                                <RankingCard
                                    title="Por área"
                                    description="Días perdidos de los empleados de cada área"
                                    isEmpty={detail.workspaces.length === 0}
                                    head={
                                        <>
                                            <TableHead>Área</TableHead>
                                            <TableHead className="text-right">
                                                Empleados
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Días
                                            </TableHead>
                                        </>
                                    }
                                >
                                    {detail.workspaces.map((workspace) => (
                                        <TableRow key={workspace.name}>
                                            <TableCell className="whitespace-normal">
                                                {workspace.name}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {workspace.employees}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {workspace.days}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </RankingCard>

                                <RankingCard
                                    title="Empleados con más días"
                                    description="Los 10 con más días perdidos"
                                    isEmpty={detail.employees.length === 0}
                                    head={
                                        <>
                                            <TableHead>Empleado</TableHead>
                                            <TableHead className="text-right">
                                                Médicos
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Días
                                            </TableHead>
                                        </>
                                    }
                                >
                                    {detail.employees.map((employee) => (
                                        <TableRow key={employee.key}>
                                            <TableCell className="whitespace-normal">
                                                <Link
                                                    href={absencesOfEmployee(
                                                        employee.key,
                                                    )}
                                                    className="font-medium hover:underline"
                                                >
                                                    {employee.full_name}
                                                </Link>
                                                <span className="block text-xs text-muted-foreground">
                                                    {employee.workspace ??
                                                        'Sin área'}
                                                    {employee.dismissed &&
                                                        ' · Despedido'}
                                                </span>
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {employee.medical_days}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {employee.days}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </RankingCard>

                                <RankingCard
                                    title="Diagnósticos (CIE-10)"
                                    description="Los 10 con más días perdidos, de las ausencias con diagnóstico"
                                    isEmpty={detail.diagnoses.length === 0}
                                    head={
                                        <>
                                            <TableHead>Código</TableHead>
                                            <TableHead className="text-right">
                                                Ausencias
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Días
                                            </TableHead>
                                        </>
                                    }
                                >
                                    {detail.diagnoses.map((diagnosis) => (
                                        <TableRow key={diagnosis.code}>
                                            <TableCell className="font-mono">
                                                {diagnosis.code}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {diagnosis.absences}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {diagnosis.days}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </RankingCard>
                            </div>

                            <p className="text-xs text-muted-foreground">
                                Los días son días calendario de cada ausencia
                                dentro del periodo; una ausencia que empieza
                                antes o termina después solo cuenta sus días
                                dentro del periodo. La tasa usa el personal
                                actual de la empresa.
                            </p>
                        </div>
                    )}
                </Deferred>
            </div>
        </>
    );
}
