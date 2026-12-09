import { Deferred, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    Cake,
    HeartHandshake,
    List,
    UserRoundX,
    Users,
    Venus,
    Mars,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useCallback, useState } from 'react';
import DashboardFilters, {
    hasDashboardFilters,
} from '@/components/employees/dashboard/dashboard-filters';
import SegmentBarChart from '@/components/employees/dashboard/segment-bar-chart';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import {
    index as companiesIndex,
    show as companiesShow,
} from '@/routes/companies';
import {
    dashboard as employeesDashboard,
    index as employeesIndex,
} from '@/routes/employees';
import type {
    Company,
    EmployeeDashboardFilters,
    EmployeeDashboardStats,
    Gender,
    VulnerabilityGroupOption,
    Workspace,
} from '@/types';

type DashboardProps = {
    company: Company;
    filters: EmployeeDashboardFilters;
    workspaces: Workspace[];
    vulnerabilityGroups: VulnerabilityGroupOption[];
    stats?: EmployeeDashboardStats;
};

const genders: Gender[] = ['male', 'female', 'other'];

function filtersQuery(
    filters: EmployeeDashboardFilters,
): Record<string, string | number> {
    const query: Record<string, string | number> = {};

    for (const [key, value] of Object.entries(filters)) {
        if (value !== null) {
            query[key] = value;
        }
    }

    return query;
}

function percentage(part: number, total: number): string {
    return total === 0 ? '0 %' : `${Math.round((part / total) * 100)} %`;
}

function StatTile({
    icon: Icon,
    label,
    value,
    detail,
}: {
    icon: LucideIcon;
    label: string;
    value: string | number;
    detail?: string;
}) {
    return (
        <Card className="py-4">
            <CardContent className="flex items-start gap-3 px-4">
                <div className="rounded-lg bg-muted p-2 text-muted-foreground">
                    <Icon className="size-4" />
                </div>
                <div className="flex min-w-0 flex-col">
                    <span className="text-sm text-muted-foreground">
                        {label}
                    </span>
                    <span className="text-2xl font-semibold tabular-nums">
                        {value}
                    </span>
                    {detail && (
                        <span className="text-xs text-muted-foreground">
                            {detail}
                        </span>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

function DashboardSkeleton() {
    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                {Array.from({ length: 5 }, (_, index) => (
                    <Skeleton key={index} className="h-24 rounded-xl" />
                ))}
            </div>
            <div className="grid gap-4 lg:grid-cols-2">
                {Array.from({ length: 4 }, (_, index) => (
                    <Skeleton key={index} className="h-72 rounded-xl" />
                ))}
            </div>
        </div>
    );
}

export default function Dashboard({
    company,
    filters: appliedFilters,
    workspaces,
    vulnerabilityGroups,
    stats,
}: DashboardProps) {
    const [filters, setFilters] =
        useState<EmployeeDashboardFilters>(appliedFilters);
    const [isRefreshing, setIsRefreshing] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Empresas', href: companiesIndex() },
            { title: company.name, href: companiesShow(company.slug) },
            { title: 'Empleados', href: employeesIndex(company.slug) },
            { title: 'Dashboard', href: employeesDashboard(company.slug) },
        ],
    });

    const applyFilters = useCallback(
        (nextFilters: EmployeeDashboardFilters) => {
            setFilters(nextFilters);

            router.get(
                employeesDashboard(company.slug).url,
                filtersQuery(nextFilters),
                {
                    only: ['stats', 'filters'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    onStart: () => setIsRefreshing(true),
                    onFinish: () => setIsRefreshing(false),
                },
            );
        },
        [company.slug],
    );

    const selectedAgeGroup = stats?.byAgeGroup.find(
        (group) =>
            group.min === filters.min_age && group.max === filters.max_age,
    );

    return (
        <>
            <Head title={`Dashboard de empleados - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Dashboard de empleados"
                        description={`Composición del personal de ${company.name}`}
                    />
                    <Button variant="outline" asChild>
                        <Link href={employeesIndex(company.slug)}>
                            <List />
                            Ver listado
                        </Link>
                    </Button>
                </div>

                <DashboardFilters
                    filters={filters}
                    workspaces={workspaces}
                    vulnerabilityGroups={vulnerabilityGroups}
                    onChange={applyFilters}
                />

                <Deferred data="stats" fallback={<DashboardSkeleton />}>
                    {stats && (
                        <div
                            className={cn(
                                'flex flex-col gap-4 transition-opacity',
                                isRefreshing && 'opacity-60',
                            )}
                            aria-busy={isRefreshing}
                        >
                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                                <StatTile
                                    icon={Users}
                                    label={
                                        hasDashboardFilters(filters)
                                            ? 'Empleados en el grupo'
                                            : 'Empleados'
                                    }
                                    value={stats.summary.employees}
                                    detail={
                                        hasDashboardFilters(filters)
                                            ? `${percentage(stats.summary.employees, stats.summary.companyEmployees)} de ${stats.summary.companyEmployees} en la empresa`
                                            : undefined
                                    }
                                />
                                <StatTile
                                    icon={Cake}
                                    label="Edad promedio"
                                    value={
                                        stats.summary.averageAge === null
                                            ? '—'
                                            : `${stats.summary.averageAge.toLocaleString('es')} años`
                                    }
                                />
                                <StatTile
                                    icon={Venus}
                                    label="Mujeres"
                                    value={stats.summary.women}
                                    detail={percentage(
                                        stats.summary.women,
                                        stats.summary.employees,
                                    )}
                                />
                                <StatTile
                                    icon={Mars}
                                    label="Hombres"
                                    value={stats.summary.men}
                                    detail={percentage(
                                        stats.summary.men,
                                        stats.summary.employees,
                                    )}
                                />
                                <StatTile
                                    icon={HeartHandshake}
                                    label="En grupos vulnerables"
                                    value={stats.summary.vulnerable}
                                    detail={percentage(
                                        stats.summary.vulnerable,
                                        stats.summary.employees,
                                    )}
                                />
                            </div>

                            {stats.summary.withoutWorkspace > 0 && (
                                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <UserRoundX className="size-4" />
                                    {stats.summary.withoutWorkspace === 1
                                        ? '1 empleado del grupo no tiene área asignada.'
                                        : `${stats.summary.withoutWorkspace} empleados del grupo no tienen área asignada.`}
                                </p>
                            )}

                            <div className="grid gap-4 lg:grid-cols-2">
                                <SegmentBarChart
                                    title="Por área de trabajo"
                                    description="Empleados de cada área."
                                    segments={stats.byWorkspace}
                                    activeKey={
                                        filters.workspace_id === null
                                            ? null
                                            : String(filters.workspace_id)
                                    }
                                    isSelectable={(segment) =>
                                        segment.id !== null
                                    }
                                    onSelect={(segment) =>
                                        applyFilters({
                                            ...filters,
                                            workspace_id:
                                                filters.workspace_id ===
                                                segment.id
                                                    ? null
                                                    : segment.id,
                                            position_id: null,
                                        })
                                    }
                                    emptyMessage="La empresa no tiene áreas de trabajo."
                                />
                                <SegmentBarChart
                                    title="Por cargo"
                                    description="Los cargos con más empleados."
                                    segments={stats.byPosition}
                                    activeKey={
                                        filters.position_id === null
                                            ? null
                                            : String(filters.position_id)
                                    }
                                    isSelectable={(segment) =>
                                        segment.id !== null
                                    }
                                    onSelect={(segment) =>
                                        applyFilters({
                                            ...filters,
                                            workspace_id:
                                                filters.position_id ===
                                                segment.id
                                                    ? filters.workspace_id
                                                    : segment.workspaceId,
                                            position_id:
                                                filters.position_id ===
                                                segment.id
                                                    ? null
                                                    : segment.id,
                                        })
                                    }
                                    emptyMessage="Ningún empleado del grupo tiene cargo."
                                />
                                <SegmentBarChart
                                    title="Por edad"
                                    description="Empleados en cada rango de edad."
                                    layout="vertical"
                                    segments={stats.byAgeGroup}
                                    activeKey={selectedAgeGroup?.key ?? null}
                                    onSelect={(segment) =>
                                        applyFilters({
                                            ...filters,
                                            ...(selectedAgeGroup?.key ===
                                            segment.key
                                                ? {
                                                      min_age: null,
                                                      max_age: null,
                                                  }
                                                : {
                                                      min_age: segment.min,
                                                      max_age: segment.max,
                                                  }),
                                        })
                                    }
                                />
                                <SegmentBarChart
                                    title="Por sexo"
                                    description="Empleados según su sexo registrado."
                                    segments={stats.byGender}
                                    activeKey={filters.gender}
                                    isSelectable={(segment) =>
                                        genders.includes(segment.key as Gender)
                                    }
                                    onSelect={(segment) =>
                                        applyFilters({
                                            ...filters,
                                            gender:
                                                filters.gender === segment.key
                                                    ? null
                                                    : (segment.key as Gender),
                                        })
                                    }
                                />
                                <SegmentBarChart
                                    title="Por grupo vulnerable"
                                    description="Empleados con una condición vigente. Una persona puede estar en varios grupos."
                                    segments={stats.byVulnerability}
                                    activeKey={
                                        filters.vulnerability_group_id === null
                                            ? null
                                            : String(
                                                  filters.vulnerability_group_id,
                                              )
                                    }
                                    onSelect={(segment) =>
                                        applyFilters({
                                            ...filters,
                                            vulnerability_group_id:
                                                filters.vulnerability_group_id ===
                                                segment.id
                                                    ? null
                                                    : segment.id,
                                        })
                                    }
                                    emptyMessage="No hay grupos vulnerables registrados."
                                    className="lg:col-span-2"
                                />
                            </div>
                        </div>
                    )}
                </Deferred>
            </div>
        </>
    );
}
