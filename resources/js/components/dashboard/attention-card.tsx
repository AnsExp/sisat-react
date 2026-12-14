import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { CalendarX, ClipboardList, HeartPulse } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';
import {
    employee as absencesEmployee,
    index as absencesIndex,
} from '@/routes/absences';
import { show as employeesShow } from '@/routes/employees';
import { activity as sisatActivity, show as sisatShow } from '@/routes/sisat';
import { index as vulnerabilityGroupsIndex } from '@/routes/vulnerability-groups';
import type { DashboardStats } from '@/types';

const dateFormatter = new Intl.DateTimeFormat('es', {
    day: 'numeric',
    month: 'short',
});

/** Formats a Y-m-d date without moving it to another day by the time zone. */
function formatDate(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00`));
}

function AttentionSection({
    icon: Icon,
    title,
    total,
    shown,
    emptyMessage,
    moreHref,
    children,
}: {
    icon: LucideIcon;
    title: string;
    total: number;
    shown: number;
    emptyMessage: string;
    moreHref: InertiaLinkProps['href'];
    children: ReactNode;
}) {
    return (
        <section className="grid content-start gap-2">
            <h3 className="flex items-center gap-2 text-sm font-medium">
                <Icon className="size-4 text-muted-foreground" />
                {title}
                <span className="ml-auto rounded-full bg-muted px-2 text-xs tabular-nums">
                    {total}
                </span>
            </h3>
            {total === 0 ? (
                <p className="text-sm text-muted-foreground">{emptyMessage}</p>
            ) : (
                <>
                    <ul className="grid gap-1">{children}</ul>
                    {total > shown && (
                        <Link
                            href={moreHref}
                            className="text-xs text-muted-foreground underline-offset-4 hover:underline"
                        >
                            Ver los {total}
                        </Link>
                    )}
                </>
            )}
        </section>
    );
}

function AttentionRow({
    href,
    title,
    detail,
}: {
    href: InertiaLinkProps['href'];
    title: string;
    detail: string;
}) {
    return (
        <li>
            <Link
                href={href}
                className="grid rounded-md px-2 py-1 hover:bg-muted/50"
            >
                <span className="line-clamp-1 text-sm">{title}</span>
                <span className="line-clamp-1 text-xs text-muted-foreground">
                    {detail}
                </span>
            </Link>
        </li>
    );
}

/**
 * What needs attention today: who is absent, which vulnerability
 * conditions end within 30 days and which SISAT activities are not started.
 */
export default function AttentionCard({
    attention,
    className,
}: {
    attention: DashboardStats['attention'];
    className?: string;
}) {
    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Para atender hoy</CardTitle>
                <CardDescription>
                    Ausencias en curso, condiciones de vulnerabilidad por vencer
                    y actividades sin empezar
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6 md:grid-cols-3">
                <AttentionSection
                    icon={CalendarX}
                    title="Ausentes hoy"
                    total={attention.absent_today_total}
                    shown={attention.absent_today.length}
                    emptyMessage="Nadie está ausente hoy."
                    moreHref={absencesIndex()}
                >
                    {attention.absent_today.map((absence) => (
                        <AttentionRow
                            key={absence.key}
                            href={absencesEmployee(absence.key)}
                            title={absence.full_name}
                            detail={`${absence.cause} · hasta el ${formatDate(absence.ends_on)}`}
                        />
                    ))}
                </AttentionSection>
                <AttentionSection
                    icon={HeartPulse}
                    title="Vulnerabilidad por vencer"
                    total={attention.expiring_vulnerabilities_total}
                    shown={attention.expiring_vulnerabilities.length}
                    emptyMessage="Ninguna condición vence en los próximos 30 días."
                    moreHref={vulnerabilityGroupsIndex()}
                >
                    {attention.expiring_vulnerabilities.map((vulnerability) => (
                        <AttentionRow
                            key={`${vulnerability.key}-${vulnerability.group}`}
                            href={employeesShow(vulnerability.key)}
                            title={vulnerability.full_name}
                            detail={`${vulnerability.group} · vence el ${formatDate(vulnerability.valid_to)}`}
                        />
                    ))}
                </AttentionSection>
                <AttentionSection
                    icon={ClipboardList}
                    title="Actividades sin empezar"
                    total={attention.pending_activities_total}
                    shown={attention.pending_activities.length}
                    emptyMessage="Todas las actividades SISAT tienen avance."
                    moreHref={sisatShow()}
                >
                    {attention.pending_activities.map((activity) => (
                        <AttentionRow
                            key={activity.slug}
                            href={sisatActivity({
                                module: activity.module_slug,
                                activity: activity.slug,
                            })}
                            title={activity.name}
                            detail={activity.module}
                        />
                    ))}
                </AttentionSection>
            </CardContent>
        </Card>
    );
}
