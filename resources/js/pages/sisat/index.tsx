import { Deferred, Head, setLayoutProps } from '@inertiajs/react';
import { CircleCheck, CircleDashed, CircleDot, Layers } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import {
    ComplianceBar,
    complianceStatuses,
    formatPercentage,
} from '@/components/sisat/compliance-status';
import ModuleCard from '@/components/sisat/module-card';
import ModuleProgressChart from '@/components/sisat/module-progress-chart';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import {
    index as companiesIndex,
    show as companiesShow,
} from '@/routes/companies';
import { index as sisatIndex } from '@/routes/sisat';
import type {
    Company,
    ComplianceStatus,
    ModuleCompliance,
    SisatCompliance,
} from '@/types';

type IndexProps = {
    company: Company;
    compliance?: SisatCompliance;
};

type StatusFilter = ComplianceStatus | 'all';

function StatTile({
    icon: Icon,
    label,
    value,
    detail,
    iconClassName,
}: {
    icon: LucideIcon;
    label: string;
    value: string | number;
    detail?: string;
    iconClassName?: string;
}) {
    return (
        <Card className="py-4">
            <CardContent className="flex items-start gap-3 px-4">
                <div className="rounded-lg bg-muted p-2 text-muted-foreground">
                    <Icon className={iconClassName ?? 'size-4'} />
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

function GlobalProgressCard({ compliance }: { compliance: SisatCompliance }) {
    const { summary } = compliance;
    const status: ComplianceStatus =
        compliance.progress >= 100
            ? 'completed'
            : compliance.progress > 0
              ? 'in_progress'
              : 'pending';

    return (
        <Card className="py-5">
            <CardContent className="flex flex-col gap-4 px-5">
                <div className="flex flex-wrap items-end justify-between gap-2">
                    <div className="flex flex-col">
                        <span className="text-sm text-muted-foreground">
                            Cumplimiento global del SISAT
                        </span>
                        <span className="text-4xl font-semibold tabular-nums">
                            {formatPercentage(compliance.progress)}
                        </span>
                    </div>
                    <span className="text-sm text-muted-foreground">
                        {summary.activities} actividades aplican a la empresa
                        {summary.notApplicable > 0 &&
                            ` · ${summary.notApplicable} no aplican`}
                    </span>
                </div>
                <ComplianceBar
                    progress={compliance.progress}
                    status={status}
                    className="h-3"
                />
            </CardContent>
        </Card>
    );
}

function SisatSkeleton() {
    return (
        <div className="flex flex-col gap-4">
            <Skeleton className="h-32 rounded-xl" />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {Array.from({ length: 4 }, (_, index) => (
                    <Skeleton key={index} className="h-24 rounded-xl" />
                ))}
            </div>
            <Skeleton className="h-72 rounded-xl" />
            {Array.from({ length: 3 }, (_, index) => (
                <Skeleton key={index} className="h-24 rounded-xl" />
            ))}
        </div>
    );
}

export default function Index({ company, compliance }: IndexProps) {
    const [statusFilter, setStatusFilter] = useState<StatusFilter>('all');
    const [openModuleIds, setOpenModuleIds] = useState<number[]>([]);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Empresas', href: companiesIndex() },
            { title: company.name, href: companiesShow(company.slug) },
            { title: 'SISAT', href: sisatIndex(company.slug) },
        ],
    });

    const setModuleOpen = (moduleId: number, isOpen: boolean) =>
        setOpenModuleIds((ids) =>
            isOpen
                ? [...new Set([...ids, moduleId])]
                : ids.filter((id) => id !== moduleId),
        );

    const goToModule = (module: ModuleCompliance) => {
        setStatusFilter('all');
        setModuleOpen(module.id, true);
        document
            .getElementById(`modulo-${module.slug}`)
            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const visibleModules = (compliance?.modules ?? [])
        .map((module) => ({
            module,
            activities:
                statusFilter === 'all'
                    ? module.activities
                    : module.activities.filter(
                          (activity) => activity.status === statusFilter,
                      ),
        }))
        .filter(
            ({ activities }) => statusFilter === 'all' || activities.length > 0,
        );

    const allOpen =
        visibleModules.length > 0 &&
        visibleModules.every(({ module }) => openModuleIds.includes(module.id));

    return (
        <>
            <Head title={`SISAT - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Cumplimiento SISAT"
                    description={`Avance de ${company.name} en los módulos y actividades que le aplican${company.ciiu?.level_label ? ` (riesgo ${company.ciiu.level_label.toLowerCase()})` : ''}.`}
                />

                <Deferred data="compliance" fallback={<SisatSkeleton />}>
                    {compliance &&
                        (compliance.summary.activities === 0 ? (
                            <p className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                                Ninguna actividad del SISAT aplica a esta
                                empresa con su nivel de riesgo y número de
                                empleados.
                            </p>
                        ) : (
                            <div className="flex flex-col gap-4">
                                <GlobalProgressCard compliance={compliance} />

                                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                    <StatTile
                                        icon={Layers}
                                        label="Módulos completados"
                                        value={`${compliance.summary.completedModules} / ${compliance.summary.modules}`}
                                    />
                                    <StatTile
                                        icon={CircleCheck}
                                        iconClassName={`size-4 ${complianceStatuses.completed.text}`}
                                        label="Actividades completadas"
                                        value={compliance.summary.completed}
                                        detail={`de ${compliance.summary.activities} actividades`}
                                    />
                                    <StatTile
                                        icon={CircleDot}
                                        iconClassName={`size-4 ${complianceStatuses.in_progress.text}`}
                                        label="Actividades en curso"
                                        value={compliance.summary.inProgress}
                                        detail="Con avance parcial"
                                    />
                                    <StatTile
                                        icon={CircleDashed}
                                        label="Actividades pendientes"
                                        value={compliance.summary.pending}
                                        detail="Sin avance"
                                    />
                                </div>

                                <ModuleProgressChart
                                    modules={compliance.modules}
                                    onSelect={goToModule}
                                />

                                <div className="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                                    <h2 className="text-lg font-semibold">
                                        Módulos y actividades
                                    </h2>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <ToggleGroup
                                            type="single"
                                            variant="outline"
                                            size="sm"
                                            value={statusFilter}
                                            onValueChange={(value) => {
                                                if (!value) {
                                                    return;
                                                }

                                                setStatusFilter(
                                                    value as StatusFilter,
                                                );

                                                if (value !== 'all') {
                                                    setOpenModuleIds(
                                                        compliance.modules.map(
                                                            (module) =>
                                                                module.id,
                                                        ),
                                                    );
                                                }
                                            }}
                                            aria-label="Filtrar actividades por estado"
                                        >
                                            <ToggleGroupItem value="all">
                                                Todas
                                            </ToggleGroupItem>
                                            <ToggleGroupItem value="pending">
                                                Pendientes
                                            </ToggleGroupItem>
                                            <ToggleGroupItem value="in_progress">
                                                En curso
                                            </ToggleGroupItem>
                                            <ToggleGroupItem value="completed">
                                                Completadas
                                            </ToggleGroupItem>
                                        </ToggleGroup>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                setOpenModuleIds(
                                                    allOpen
                                                        ? []
                                                        : visibleModules.map(
                                                              ({ module }) =>
                                                                  module.id,
                                                          ),
                                                )
                                            }
                                        >
                                            {allOpen
                                                ? 'Contraer todo'
                                                : 'Expandir todo'}
                                        </Button>
                                    </div>
                                </div>

                                {visibleModules.length === 0 ? (
                                    <p className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                                        Ninguna actividad tiene el estado
                                        elegido.
                                    </p>
                                ) : (
                                    <div className="flex flex-col gap-3">
                                        {visibleModules.map(
                                            ({ module, activities }) => (
                                                <ModuleCard
                                                    key={module.id}
                                                    module={module}
                                                    activities={activities}
                                                    isOpen={openModuleIds.includes(
                                                        module.id,
                                                    )}
                                                    onOpenChange={(isOpen) =>
                                                        setModuleOpen(
                                                            module.id,
                                                            isOpen,
                                                        )
                                                    }
                                                />
                                            ),
                                        )}
                                    </div>
                                )}
                            </div>
                        ))}
                </Deferred>
            </div>
        </>
    );
}
