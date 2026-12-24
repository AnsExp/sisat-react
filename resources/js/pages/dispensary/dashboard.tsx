import { Deferred, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Download, List } from 'lucide-react';
import { useState } from 'react';
import {
    CareBreakdownChart,
    CareTrendChart,
} from '@/components/dispensary/dashboard/care-charts';
import RankingTable from '@/components/dispensary/dashboard/ranking-table';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { formatRange } from '@/components/vulnerability-groups/date-range';
import DateRangeFields from '@/components/vulnerability-groups/date-range-fields';
import { cn } from '@/lib/utils';
import {
    dashboard as dispensaryDashboard,
    index as dispensaryIndex,
} from '@/routes/dispensary';
import { pdf as dashboardPdf } from '@/routes/dispensary/dashboard';
import type { DateRange, DispensaryDashboardStats } from '@/types';

type DashboardProps = {
    period: DateRange;
    stats?: DispensaryDashboardStats;
};

const emptyText = 'Sin atenciones en el periodo.';

function StatTile({
    label,
    value,
    detail,
}: {
    label: string;
    value: number;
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

function DashboardSkeleton() {
    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {Array.from({ length: 4 }, (_, index) => (
                    <Skeleton key={index} className="h-24 rounded-xl" />
                ))}
            </div>
            <Skeleton className="h-80 rounded-xl" />
            <div className="grid gap-4 xl:grid-cols-2">
                <Skeleton className="h-72 rounded-xl" />
                <Skeleton className="h-72 rounded-xl" />
            </div>
        </div>
    );
}

/**
 * What the dispensary attended in a period: how many cares and of whom, over
 * time, by type and disposition, and the most frequent diagnoses, areas,
 * medications and employees.
 */
export default function Dashboard({ period, stats }: DashboardProps) {
    const [range, setRange] = useState<DateRange>(period);
    const [isRefreshing, setIsRefreshing] = useState(false);
    const isDirty = range.from !== period.from || range.to !== period.to;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Dispensario', href: dispensaryIndex() },
            { title: 'Dashboard', href: dispensaryDashboard() },
        ],
    });

    const apply = () =>
        router.get(dispensaryDashboard().url, range, {
            only: ['stats', 'period'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsRefreshing(true),
            onFinish: () => setIsRefreshing(false),
        });

    return (
        <>
            <Head title="Dashboard del dispensario" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Dashboard del dispensario"
                        description={`Atenciones médicas del ${formatRange(period)}.`}
                    />
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={dispensaryIndex({ query: period })}>
                                <List />
                                Ver atenciones del periodo
                            </Link>
                        </Button>
                        <Button asChild>
                            <a
                                href={dashboardPdf.url({ query: period })}
                                download
                            >
                                <Download />
                                Descargar PDF
                            </a>
                        </Button>
                    </div>
                </div>

                <form
                    className="flex flex-wrap items-center gap-2 rounded-xl border p-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        apply();
                    }}
                >
                    <DateRangeFields
                        id="dispensary-period"
                        label="Periodo"
                        value={range}
                        onChange={setRange}
                    />
                    <Button type="submit" disabled={!isDirty || isRefreshing}>
                        {isRefreshing && <Spinner />}
                        Aplicar
                    </Button>
                </form>

                <Deferred data="stats" fallback={<DashboardSkeleton />}>
                    {stats && (
                        <div
                            className={cn(
                                'flex flex-col gap-4 transition-opacity',
                                isRefreshing && 'opacity-50',
                            )}
                            aria-busy={isRefreshing}
                        >
                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                <StatTile
                                    label="Atenciones"
                                    value={stats.summary.cares}
                                    detail="De todos los tipos"
                                />
                                <StatTile
                                    label="Empleados atendidos"
                                    value={stats.summary.employees_seen}
                                    detail={`De ${stats.summary.employees_total} empleados de la empresa`}
                                />
                                <StatTile
                                    label="Atenciones por accidente de trabajo"
                                    value={stats.summary.work_accidents}
                                    detail="Un accidente puede tener varias"
                                />
                                <StatTile
                                    label="Reposos médicos"
                                    value={stats.summary.medical_rests}
                                    detail={`Además, ${stats.summary.referrals} con referencia a otro centro`}
                                />
                            </div>

                            <CareTrendChart trend={stats.trend} />

                            <div className="grid gap-4 xl:grid-cols-2">
                                <CareBreakdownChart
                                    title="Por tipo de atención"
                                    description="Atenciones de cada tipo"
                                    rows={stats.types}
                                />
                                <CareBreakdownChart
                                    title="Por disposición"
                                    description="Qué hizo el empleado después de la atención"
                                    rows={stats.dispositions}
                                />
                            </div>

                            <div className="grid gap-4 xl:grid-cols-2">
                                <RankingTable
                                    title="Diagnósticos más frecuentes (CIE-10)"
                                    description="Los 10 con más atenciones"
                                    columns={[
                                        'Diagnóstico',
                                        'Empleados',
                                        'Atenciones',
                                    ]}
                                    emptyText={emptyText}
                                    rows={stats.diagnoses.map((diagnosis) => ({
                                        key: diagnosis.code,
                                        name: diagnosis.description,
                                        detail: diagnosis.code,
                                        values: [
                                            diagnosis.employees,
                                            diagnosis.cares,
                                        ],
                                    }))}
                                />
                                <RankingTable
                                    title="Por área"
                                    description="Atenciones de los empleados de cada área"
                                    columns={[
                                        'Área',
                                        'Empleados',
                                        'Atenciones',
                                    ]}
                                    emptyText={emptyText}
                                    rows={stats.workspaces.map((workspace) => ({
                                        key: workspace.name,
                                        name: workspace.name,
                                        values: [
                                            workspace.employees,
                                            workspace.cares,
                                        ],
                                    }))}
                                />
                                <RankingTable
                                    title="Medicamentos más entregados"
                                    description="Los 10 con más unidades entregadas en las atenciones"
                                    columns={[
                                        'Medicamento',
                                        'Atenciones',
                                        'Unidades',
                                    ]}
                                    emptyText="Sin medicamentos entregados en el periodo."
                                    rows={stats.medications.map(
                                        (medication, index) => ({
                                            key: `${index}-${medication.name}`,
                                            name: medication.name,
                                            detail: medication.unit,
                                            values: [
                                                medication.cares,
                                                medication.quantity,
                                            ],
                                        }),
                                    )}
                                />
                                <RankingTable
                                    title="Empleados con más atenciones"
                                    description="Los 10 que más acudieron al dispensario"
                                    columns={['Empleado', 'Atenciones']}
                                    emptyText={emptyText}
                                    rows={stats.employees.map((employee) => ({
                                        key: employee.key,
                                        name: (
                                            <Link
                                                href={dispensaryIndex({
                                                    query: {
                                                        ...period,
                                                        search: employee.id_card,
                                                    },
                                                })}
                                                className="font-medium hover:underline"
                                            >
                                                {employee.full_name}
                                            </Link>
                                        ),
                                        detail: `${employee.workspace ?? 'Sin área'}${employee.dismissed ? ' · Despedido' : ''}`,
                                        values: [employee.cares],
                                    }))}
                                />
                            </div>
                        </div>
                    )}
                </Deferred>
            </div>
        </>
    );
}
