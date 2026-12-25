import { useCan } from '@/hooks/use-can';
import { Deferred, Head, Link } from '@inertiajs/react';
import TrendChart from '@/components/absences/dashboard/trend-chart';
import AccidentsChart from '@/components/dashboard/accidents-chart';
import AttentionCard from '@/components/dashboard/attention-card';
import CountList from '@/components/dashboard/count-list';
import DashboardHeader from '@/components/dashboard/dashboard-header';
import FemoCard from '@/components/dashboard/femo-card';
import KpiCards from '@/components/dashboard/kpi-cards';
import ModuleComplianceChart from '@/components/dashboard/module-compliance-chart';
import PendingCard from '@/components/dashboard/pending-card';
import { Skeleton } from '@/components/ui/skeleton';
import { dashboard } from '@/routes';
import { dashboard as absencesDashboard } from '@/routes/absences';
import { dashboard as employeesDashboard } from '@/routes/employees';
import { dashboard as vulnerabilityGroupsDashboard } from '@/routes/vulnerability-groups';
import type { Company, DashboardStats } from '@/types';

type DashboardProps = {
    currentCompany: Company;
    stats?: DashboardStats;
};

function SectionTitle({ children }: { children: string }) {
    return (
        <div className="flex items-center gap-3 pt-2">
            <h2 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                {children}
            </h2>
            <div className="h-px flex-1 bg-border" />
        </div>
    );
}

function DashboardSkeleton() {
    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                {Array.from({ length: 5 }, (_, index) => (
                    <Skeleton key={index} className="h-28 rounded-xl" />
                ))}
            </div>
            <Skeleton className="h-44 rounded-xl" />
            <Skeleton className="h-56 rounded-xl" />
            <div className="grid gap-4 lg:grid-cols-2">
                <Skeleton className="h-96 rounded-xl" />
                <Skeleton className="h-96 rounded-xl" />
            </div>
            <div className="grid gap-4 lg:grid-cols-2">
                <Skeleton className="h-72 rounded-xl" />
                <Skeleton className="h-72 rounded-xl" />
            </div>
        </div>
    );
}

export default function Dashboard({
    stats,
    currentCompany: company,
}: DashboardProps) {
    const can = useCan();
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <DashboardHeader company={company} />

                <Deferred data="stats" fallback={<DashboardSkeleton />}>
                    {stats && (
                        <div className="flex flex-col gap-4">
                            <KpiCards stats={stats} />

                            <SectionTitle>Vigilancia de la salud</SectionTitle>

                            <FemoCard femo={stats.femo} />

                            <div className="grid gap-4 lg:grid-cols-3">
                                <PendingCard
                                    pending={stats.pending}
                                    className="lg:col-span-2"
                                />
                                <AttentionCard attention={stats.attention} />
                            </div>

                            <SectionTitle>
                                Cumplimiento y seguridad
                            </SectionTitle>

                            <div className="grid gap-4 lg:grid-cols-2">
                                <ModuleComplianceChart
                                    modules={stats.modules}
                                />
                                <AccidentsChart accidents={stats.accidents} />
                            </div>

                            <SectionTitle>Población y ausentismo</SectionTitle>

                            <div className="grid gap-4 lg:grid-cols-2">
                                <div className="flex flex-col gap-2">
                                    <TrendChart trend={stats.absences.trend} />
                                    {can('read.absences') && (
                                        <Link
                                            href={absencesDashboard()}
                                            className="self-end text-xs text-muted-foreground underline-offset-4 hover:underline"
                                        >
                                            Ver el dashboard de ausentismo
                                        </Link>
                                    )}
                                </div>
                                <div className="grid gap-4">
                                    <CountList
                                        title="Empleados por área"
                                        description="Áreas de trabajo de la empresa"
                                        rows={stats.workspaces.map(
                                            (workspace) => ({
                                                key: workspace.name,
                                                label: workspace.name,
                                                count: workspace.employees,
                                            }),
                                        )}
                                        unit={['empleado', 'empleados']}
                                        emptyMessage="La empresa no tiene áreas de trabajo."
                                        link={
                                            can('dashboard.employees')
                                                ? {
                                                      label: 'Ver empleados',
                                                      href: employeesDashboard(),
                                                  }
                                                : undefined
                                        }
                                    />
                                    {stats.vulnerability_groups && (
                                        <CountList
                                            title="Grupos vulnerables"
                                            description="Empleados con una condición vigente hoy"
                                            rows={stats.vulnerability_groups.map(
                                                (group) => ({
                                                    key: group.slug,
                                                    label: group.name,
                                                    count: group.employees,
                                                }),
                                            )}
                                            unit={['empleado', 'empleados']}
                                            emptyMessage="Ningún empleado tiene una condición de vulnerabilidad vigente."
                                            link={
                                                can('read.vulnerability-groups')
                                                    ? {
                                                          label: 'Ver grupos',
                                                          href: vulnerabilityGroupsDashboard(),
                                                      }
                                                    : undefined
                                            }
                                        />
                                    )}
                                </div>
                            </div>
                        </div>
                    )}
                </Deferred>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
