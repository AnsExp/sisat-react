import { Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    CalendarX,
    ClipboardCheck,
    ListChecks,
    TriangleAlert,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { InertiaLinkProps } from '@inertiajs/react';
import { dashboard as absencesDashboard } from '@/routes/absences';
import { index as employeesIndex } from '@/routes/employees';
import { activity as sisatActivity, show as sisatShow } from '@/routes/sisat';
import { accidentsActivity } from './accidents-chart';
import type { AccidentType, DashboardStats } from '@/types';

const rateFormatter = new Intl.NumberFormat('es', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/** Short name of each case type in the open accidents card. */
const openLabels: Record<AccidentType, string> = {
    accident_with_leave: 'Con baja',
    accident_without_leave: 'Sin baja',
    incident: 'Incidentes',
};

/** Colour of the icon tile of each card. */
const tones = {
    sky: 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
    teal: 'bg-teal-500/10 text-teal-600 dark:text-teal-400',
    indigo: 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400',
    rose: 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
    amber: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
} as const;

function KpiCard({
    title,
    icon: Icon,
    tone,
    value,
    hint,
    progress,
    href,
}: {
    title: string;
    icon: LucideIcon;
    tone: keyof typeof tones;
    value: ReactNode;
    hint: ReactNode;
    /** Optional 0–100 bar under the value. */
    progress?: number;
    href: InertiaLinkProps['href'];
}) {
    return (
        <Link
            href={href}
            className="group rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <Card className="h-full gap-3 px-5 py-5 transition-all group-hover:-translate-y-0.5 group-hover:shadow-md">
                <div className="flex items-start justify-between">
                    <span
                        className={cn(
                            'flex size-10 items-center justify-center rounded-lg',
                            tones[tone],
                        )}
                    >
                        <Icon className="size-5" />
                    </span>
                    <ArrowUpRight className="size-4 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100" />
                </div>
                <div className="flex flex-col gap-0.5">
                    <span className="text-sm text-muted-foreground">
                        {title}
                    </span>
                    <span className="text-3xl font-semibold tracking-tight tabular-nums">
                        {value}
                    </span>
                </div>
                {progress !== undefined && (
                    <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-primary"
                            style={{
                                width: `${Math.min(100, Math.max(0, progress))}%`,
                            }}
                        />
                    </div>
                )}
                <p className="text-xs text-muted-foreground">{hint}</p>
            </Card>
        </Link>
    );
}

/**
 * Headline numbers of the company, each one leading to its own page.
 */
export default function KpiCards({ stats }: { stats: DashboardStats }) {
    const { employees, sisat, absences, accidents } = stats;
    const openTotal = accidents.types.reduce(
        (total, type) => total + accidents.open[type.key],
        0,
    );

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <KpiCard
                title="Empleados"
                icon={Users}
                tone="sky"
                value={employees.total}
                hint={
                    employees.new_this_month === 0
                        ? 'Sin ingresos este mes'
                        : `+${employees.new_this_month} este mes`
                }
                href={employeesIndex()}
            />
            <KpiCard
                title="Cumplimiento SISAT"
                icon={ClipboardCheck}
                tone="teal"
                value={`${Math.round(sisat.progress)} %`}
                progress={sisat.progress}
                hint={`${sisat.completed_modules} de ${sisat.modules} módulos completos`}
                href={sisatShow()}
            />
            <KpiCard
                title="Actividades completadas"
                icon={ListChecks}
                tone="indigo"
                value={`${sisat.completed} / ${sisat.activities}`}
                progress={
                    sisat.activities > 0
                        ? (sisat.completed / sisat.activities) * 100
                        : 0
                }
                hint={`${sisat.in_progress} en curso · ${sisat.pending} sin empezar`}
                href={sisatShow()}
            />
            <KpiCard
                title="Accidentes abiertos"
                icon={TriangleAlert}
                tone="rose"
                value={openTotal}
                hint={accidents.types
                    .map(
                        (type) =>
                            `${openLabels[type.key]} ${accidents.open[type.key]}`,
                    )
                    .join(' · ')}
                href={sisatActivity(accidentsActivity)}
            />
            <KpiCard
                title={`Ausentismo en ${absences.year}`}
                icon={CalendarX}
                tone="amber"
                value={`${absences.lost_days} días`}
                hint={
                    absences.medical_rate === null
                        ? 'Sin empleados registrados'
                        : `Tasa médica ${rateFormatter.format(absences.medical_rate)} %`
                }
                href={absencesDashboard()}
            />
        </div>
    );
}
