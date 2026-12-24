import { useCan } from '@/hooks/use-can';
import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { CalendarX, ClipboardList } from 'lucide-react';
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
import { activity as sisatActivity, show as sisatShow } from '@/routes/sisat';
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
    /** Page with all of them, if the user can open it. */
    moreHref?: InertiaLinkProps['href'];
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
                    {moreHref && total > shown && (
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
    href?: InertiaLinkProps['href'];
    title: string;
    detail: string;
}) {
    const content = (
        <>
            <span className="line-clamp-1 text-sm">{title}</span>
            <span className="line-clamp-1 text-xs text-muted-foreground">
                {detail}
            </span>
        </>
    );

    return (
        <li>
            {href ? (
                <Link
                    href={href}
                    className="grid rounded-md px-2 py-1 hover:bg-muted/50"
                >
                    {content}
                </Link>
            ) : (
                <div className="grid px-2 py-1">{content}</div>
            )}
        </li>
    );
}

/**
 * What needs attention today: who is absent and which SISAT activities
 * are not started. Deadlines are in the pending tray.
 */
export default function AttentionCard({
    attention,
    className,
}: {
    attention: DashboardStats['attention'];
    className?: string;
}) {
    const can = useCan();
    const canReadAbsences = can('read.absences');
    const canReadSisat = can('read.sisat');

    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Para atender hoy</CardTitle>
                <CardDescription>
                    Ausencias en curso y actividades sin empezar
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6 md:grid-cols-2 lg:grid-cols-1">
                <AttentionSection
                    icon={CalendarX}
                    title="Ausentes hoy"
                    total={attention.absent_today_total}
                    shown={attention.absent_today.length}
                    emptyMessage="Nadie está ausente hoy."
                    moreHref={canReadAbsences ? absencesIndex() : undefined}
                >
                    {attention.absent_today.map((absence) => (
                        <AttentionRow
                            key={absence.key}
                            href={
                                canReadAbsences
                                    ? absencesEmployee(absence.key)
                                    : undefined
                            }
                            title={absence.full_name}
                            detail={`${absence.cause} · hasta el ${formatDate(absence.ends_on)}`}
                        />
                    ))}
                </AttentionSection>
                <AttentionSection
                    icon={ClipboardList}
                    title="Actividades sin empezar"
                    total={attention.pending_activities_total}
                    shown={attention.pending_activities.length}
                    emptyMessage="Todas las actividades SISAT tienen avance."
                    moreHref={canReadSisat ? sisatShow() : undefined}
                >
                    {attention.pending_activities.map((activity) => (
                        <AttentionRow
                            key={activity.slug}
                            href={
                                canReadSisat
                                    ? sisatActivity({
                                          module: activity.module_slug,
                                          activity: activity.slug,
                                      })
                                    : undefined
                            }
                            title={activity.name}
                            detail={activity.module}
                        />
                    ))}
                </AttentionSection>
            </CardContent>
        </Card>
    );
}
