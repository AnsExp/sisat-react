import { Head, setLayoutProps } from '@inertiajs/react';
import { CalendarClock, CircleCheck, Circle, UserRound } from 'lucide-react';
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
import { cn } from '@/lib/utils';
import { index as sisatIndex, show as sisatShow } from '@/routes/sisat';
import type { Company, ComplianceStatus } from '@/types';

type GuidancePlanningProps = {
    company: Company;
    module: { id: number; name: string; slug: string };
    summary: {
        progress: number;
        completed: number;
        total: number;
        nextReview: string;
    };
    indicators: { label: string; value: string; hint: string }[];
    activities: {
        slug: string;
        name: string;
        responsable: string;
        progress: number;
        status: ComplianceStatus;
    }[];
    milestones: { date: string; title: string; done: boolean }[];
};

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'long' });

/** Formats a YYYY-MM-DD date without shifting it to another day. */
function formatDate(date: string): string {
    const [year, month, day] = date.split('-').map(Number);

    return dateFormatter.format(new Date(year, month - 1, day));
}

/**
 * Page of the "Guidance and planning" SISAT module.
 *
 * Example: the server sends static data (App\Http\Sisat\GuidancePlanning).
 */
export default function GuidancePlanning({
    company,
    module,
    summary,
    indicators,
    activities,
    milestones,
}: GuidancePlanningProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'SISAT', href: sisatIndex() },
            { title: company.name, href: sisatShow(company.slug) },
            { title: module.name, href: '#' },
        ],
    });

    const summaryStatus: ComplianceStatus =
        summary.progress >= 100
            ? 'completed'
            : summary.progress > 0
              ? 'in_progress'
              : 'pending';

    return (
        <>
            <Head title={`${module.name} - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Heading
                    title={module.name}
                    description={`Diagnóstico de la situación y planificación de la gestión de ${company.name}.`}
                />

                <Card className="py-5">
                    <CardContent className="flex flex-col gap-4 px-5">
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div className="flex flex-col">
                                <span className="text-sm text-muted-foreground">
                                    Avance del módulo
                                </span>
                                <span className="text-4xl font-semibold tabular-nums">
                                    {formatPercentage(summary.progress)}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {summary.completed} de {summary.total}{' '}
                                    actividades completadas
                                </span>
                            </div>
                            <span className="flex items-center gap-2 text-sm text-muted-foreground">
                                <CalendarClock className="size-4" />
                                Próxima revisión:{' '}
                                {formatDate(summary.nextReview)}
                            </span>
                        </div>
                        <ComplianceBar
                            progress={summary.progress}
                            status={summaryStatus}
                            className="h-3"
                        />
                    </CardContent>
                </Card>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {indicators.map((indicator) => (
                        <Card key={indicator.label} className="py-4">
                            <CardContent className="flex flex-col px-4">
                                <span className="text-sm text-muted-foreground">
                                    {indicator.label}
                                </span>
                                <span className="text-2xl font-semibold tabular-nums">
                                    {indicator.value}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {indicator.hint}
                                </span>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="gap-0 lg:col-span-2">
                        <CardHeader className="pb-4">
                            <CardTitle>Actividades</CardTitle>
                            <CardDescription>
                                Avance de cada actividad del módulo.
                            </CardDescription>
                        </CardHeader>
                        <ul className="divide-y border-t">
                            {activities.map((activity) => (
                                <li
                                    key={activity.slug}
                                    className="grid gap-2 px-6 py-3 sm:grid-cols-[1fr_12rem] sm:items-center sm:gap-6"
                                >
                                    <div className="flex min-w-0 flex-col gap-1">
                                        <span className="text-sm font-medium">
                                            {activity.name}
                                        </span>
                                        <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                            <UserRound className="size-3.5" />
                                            {activity.responsable}
                                        </span>
                                    </div>
                                    <div className="flex flex-col gap-1.5">
                                        <div className="flex items-center justify-between gap-2">
                                            <ComplianceStatusLabel
                                                status={activity.status}
                                            />
                                            <span className="text-sm font-medium tabular-nums">
                                                {formatPercentage(
                                                    activity.progress,
                                                )}
                                            </span>
                                        </div>
                                        <ComplianceBar
                                            progress={activity.progress}
                                            status={activity.status}
                                        />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Hitos</CardTitle>
                            <CardDescription>
                                Fechas clave del módulo.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ol className="flex flex-col gap-4">
                                {milestones.map((milestone) => {
                                    const Icon = milestone.done
                                        ? CircleCheck
                                        : Circle;

                                    return (
                                        <li
                                            key={milestone.title}
                                            className="flex items-start gap-3"
                                        >
                                            <Icon
                                                className={cn(
                                                    'mt-0.5 size-4 shrink-0',
                                                    milestone.done
                                                        ? 'text-emerald-600 dark:text-emerald-400'
                                                        : 'text-muted-foreground',
                                                )}
                                            />
                                            <div className="flex flex-col">
                                                <span
                                                    className={cn(
                                                        'text-sm font-medium',
                                                        milestone.done &&
                                                            'text-muted-foreground',
                                                    )}
                                                >
                                                    {milestone.title}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    {formatDate(milestone.date)}
                                                    {milestone.done
                                                        ? ' · Cumplido'
                                                        : ' · Pendiente'}
                                                </span>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ol>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
