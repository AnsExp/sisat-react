import { useCan } from '@/hooks/use-can';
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
    info: 'bg-info/10 text-info',
    success: 'bg-success/10 text-success',
    primary: 'bg-primary/10 text-primary',
    destructive: 'bg-destructive/10 text-destructive',
    warning: 'bg-warning/10 text-warning',
} as const;

function KpiCard({
    title,
    icon: Icon,
    tone,
    value,
    hint,
    progress,
    href,
    permission,
}: {
    title: string;
    icon: LucideIcon;
    tone: keyof typeof tones;
    value: ReactNode;
    hint: ReactNode;
    /** Optional 0–100 bar under the value. */
    progress?: number;
    href: InertiaLinkProps['href'];
    /** Permission to open its page; without it, the card is not a link. */
    permission: string;
}) {
    const can = useCan();

    const card = (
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
                {can(permission) && (
                    <ArrowUpRight className="size-4 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100" />
                )}
            </div>
            <div className="flex flex-col gap-0.5">
                <span className="text-sm text-muted-foreground">{title}</span>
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
    );

    if (!can(permission)) {
        return card;
    }

    return (
        <Link
            href={href}
            className="group rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            {card}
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
                tone="info"
                value={employees.total}
                hint={
                    employees.new_this_month === 0
                        ? 'Sin ingresos este mes'
                        : `+${employees.new_this_month} este mes`
                }
                href={employeesIndex()}
                permission="read.employees"
            />
            <KpiCard
                title="Cumplimiento SISAT"
                icon={ClipboardCheck}
                tone="success"
                value={`${Math.round(sisat.progress)} %`}
                progress={sisat.progress}
                hint={`${sisat.completed_modules} de ${sisat.modules} módulos completos`}
                href={sisatShow()}
                permission="read.sisat"
            />
            <KpiCard
                title="Actividades completadas"
                icon={ListChecks}
                tone="primary"
                value={`${sisat.completed} / ${sisat.activities}`}
                progress={
                    sisat.activities > 0
                        ? (sisat.completed / sisat.activities) * 100
                        : 0
                }
                hint={`${sisat.in_progress} en curso · ${sisat.pending} sin empezar`}
                href={sisatShow()}
                permission="read.sisat"
            />
            <KpiCard
                title="Accidentes abiertos"
                icon={TriangleAlert}
                tone="destructive"
                value={openTotal}
                hint={accidents.types
                    .map(
                        (type) =>
                            `${openLabels[type.key]} ${accidents.open[type.key]}`,
                    )
                    .join(' · ')}
                href={sisatActivity(accidentsActivity)}
                permission="read.sisat"
            />
            <KpiCard
                title={`Ausentismo en ${absences.year}`}
                icon={CalendarX}
                tone="warning"
                value={`${absences.lost_days} días`}
                hint={
                    absences.medical_rate === null
                        ? 'Sin empleados registrados'
                        : `Tasa médica ${rateFormatter.format(absences.medical_rate)} %`
                }
                href={absencesDashboard()}
                permission="read.absences"
            />
        </div>
    );
}
