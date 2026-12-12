import { Deferred, Head, Link, setLayoutProps } from '@inertiajs/react';
import { ChevronRight, UserRound } from 'lucide-react';
import Heading from '@/components/heading';
import {
    ComplianceBar,
    ComplianceStatusLabel,
    formatPercentage,
} from '@/components/sisat/compliance-status';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import sisat, {
    activity as sisatActivity,
    module as sisatModule,
} from '@/routes/sisat';
import type {
    ActivityCompliance,
    Company,
    ModuleCompliance,
    SisatActivity,
    SisatModule,
} from '@/types';

export type ModuleSummaryPageProps = {
    currentCompany: Company;
    module: SisatModule;
    /** Deferred: only has the activities that apply to the company. */
    compliance?: ModuleCompliance;
};

type ModuleSummaryProps = ModuleSummaryPageProps & {
    /** Text under the title: what the module is about. */
    description: string;
};

/**
 * Whole page of a SISAT module: its progress in the company and a link to
 * each activity with its own progress.
 */
export default function ModuleSummary({
    currentCompany: company,
    module,
    compliance,
    description,
}: ModuleSummaryProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'SISAT', href: sisat.show() },
            { title: module.name, href: sisatModule(module) },
        ],
    });

    return (
        <>
            <Head title={`${module.name} - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Heading title={module.name} description={description} />

                <Card className="py-5">
                    <CardContent className="px-5">
                        <Deferred
                            data="compliance"
                            fallback={<Skeleton className="h-24 w-full" />}
                        >
                            {compliance && (
                                <ModuleProgress compliance={compliance} />
                            )}
                        </Deferred>
                    </CardContent>
                </Card>

                <Card className="gap-0 pb-0">
                    <CardHeader className="pb-4">
                        <CardTitle>Actividades</CardTitle>
                        <CardDescription>
                            Avance de cada actividad del módulo.
                        </CardDescription>
                    </CardHeader>
                    <ul className="divide-y border-t">
                        {(module.activities ?? []).map((activity) => (
                            <li key={activity.id}>
                                <ActivityRow
                                    module={module}
                                    activity={activity}
                                    isLoading={compliance === undefined}
                                    compliance={compliance?.activities.find(
                                        ({ id }) => id === activity.id,
                                    )}
                                />
                            </li>
                        ))}
                    </ul>
                </Card>
            </div>
        </>
    );
}

function ModuleProgress({ compliance }: { compliance: ModuleCompliance }) {
    const total = compliance.activities.length;

    if (total === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Ninguna actividad de este módulo es obligatoria para la empresa,
                según su nivel de riesgo y su número de trabajadores.
            </p>
        );
    }

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-col">
                <span className="text-sm text-muted-foreground">
                    Avance del módulo
                </span>
                <span className="text-4xl font-semibold tabular-nums">
                    {formatPercentage(compliance.progress)}
                </span>
                <span className="text-sm text-muted-foreground">
                    {compliance.completed} de {total} actividades completadas
                </span>
            </div>
            <ComplianceBar
                progress={compliance.progress}
                status={compliance.status}
                className="h-3"
            />
        </div>
    );
}

function ActivityRow({
    module,
    activity,
    isLoading,
    compliance,
}: {
    module: SisatModule;
    activity: SisatActivity;
    isLoading: boolean;
    /** Undefined while loading, or when it does not apply to the company. */
    compliance?: ActivityCompliance;
}) {
    return (
        <Link
            href={sisatActivity({ module, activity })}
            className="grid gap-2 px-6 py-3 hover:bg-accent sm:grid-cols-[1fr_12rem_auto] sm:items-center sm:gap-6"
        >
            <div className="flex min-w-0 flex-col gap-1">
                <span className="text-sm font-medium">{activity.name}</span>
                {activity.responsable_label && (
                    <span className="flex items-center gap-1 text-xs text-muted-foreground">
                        <UserRound className="size-3.5" />
                        {activity.responsable_label}
                    </span>
                )}
            </div>

            {isLoading && <Skeleton className="h-8 w-full" />}
            {!isLoading && !compliance && (
                <span className="text-xs text-muted-foreground">
                    No aplica a la empresa
                </span>
            )}
            {compliance && (
                <div className="flex flex-col gap-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <ComplianceStatusLabel status={compliance.status} />
                        <span className="text-sm font-medium tabular-nums">
                            {formatPercentage(compliance.progress)}
                        </span>
                    </div>
                    <ComplianceBar
                        progress={compliance.progress}
                        status={compliance.status}
                    />
                </div>
            )}

            <ChevronRight className="hidden size-4 shrink-0 text-muted-foreground sm:block" />
        </Link>
    );
}
