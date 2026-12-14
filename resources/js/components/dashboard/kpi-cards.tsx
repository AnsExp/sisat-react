import { Link } from '@inertiajs/react';
import {
    CalendarX,
    ClipboardCheck,
    ListChecks,
    TriangleAlert,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import type { InertiaLinkProps } from '@inertiajs/react';
import { dashboard as absencesDashboard } from '@/routes/absences';
import { index as employeesIndex } from '@/routes/employees';
import { activity as sisatActivity, show as sisatShow } from '@/routes/sisat';
import { accidentsActivity } from './accidents-chart';
import type { DashboardStats } from '@/types';

const rateFormatter = new Intl.NumberFormat('es', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function KpiCard({
    title,
    icon: Icon,
    value,
    hint,
    href,
}: {
    title: string;
    icon: LucideIcon;
    value: ReactNode;
    hint: ReactNode;
    href: InertiaLinkProps['href'];
}) {
    return (
        <Link
            href={href}
            className="group rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <Card className="h-full gap-2 transition-colors group-hover:bg-muted/50">
                <CardHeader className="flex flex-row items-center justify-between">
                    <CardDescription>{title}</CardDescription>
                    <Icon className="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div className="text-2xl font-semibold tabular-nums">
                        {value}
                    </div>
                    <p className="text-xs text-muted-foreground">{hint}</p>
                </CardContent>
            </Card>
        </Link>
    );
}

/**
 * Headline numbers of the company, each one leading to its own page.
 */
export default function KpiCards({ stats }: { stats: DashboardStats }) {
    const { employees, sisat, absences, accidents } = stats;
    const accidentsTotal =
        accidents.year.accident_with_leave +
        accidents.year.accident_without_leave;

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <KpiCard
                title="Empleados"
                icon={Users}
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
                value={`${Math.round(sisat.progress)} %`}
                hint={`${sisat.completed_modules} de ${sisat.modules} módulos completos`}
                href={sisatShow()}
            />
            <KpiCard
                title="Actividades completadas"
                icon={ListChecks}
                value={`${sisat.completed} / ${sisat.activities}`}
                hint={`${sisat.in_progress} en curso · ${sisat.pending} sin empezar`}
                href={sisatShow()}
            />
            <KpiCard
                title={`Accidentes en ${absences.year}`}
                icon={TriangleAlert}
                value={accidentsTotal}
                hint={`${accidents.year.accident_with_leave} con baja · ${accidents.year.incident} incidentes`}
                href={sisatActivity(accidentsActivity)}
            />
            <KpiCard
                title={`Ausentismo en ${absences.year}`}
                icon={CalendarX}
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
