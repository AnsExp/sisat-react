import {
    BriefcaseBusiness,
    CalendarOff,
    FileText,
    ShieldAlert,
    ShieldCheck,
    Stethoscope,
    UserX,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import { document as documentStorage } from '@/routes';

export type TimelineEventType =
    | 'hired'
    | 'fired'
    | 'femo'
    | 'absence'
    | 'vulnerability_start'
    | 'vulnerability_end'
    | 'document';

export type TimelineEvent = {
    /** YYYY-MM-DD */
    date: string;
    type: TimelineEventType;
    title: string;
    detail: string | null;
    documents: { sha256: string; filename: string }[];
};

/** Events shown before "Ver todo". */
const INITIAL_EVENTS = 8;

const eventStyles: Record<
    TimelineEventType,
    { icon: LucideIcon; className: string }
> = {
    hired: {
        icon: BriefcaseBusiness,
        className:
            'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    },
    fired: {
        icon: UserX,
        className:
            'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300',
    },
    femo: {
        icon: Stethoscope,
        className: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
    },
    absence: {
        icon: CalendarOff,
        className:
            'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    },
    vulnerability_start: {
        icon: ShieldAlert,
        className:
            'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
    },
    vulnerability_end: {
        icon: ShieldCheck,
        className: 'bg-muted text-muted-foreground',
    },
    document: {
        icon: FileText,
        className: 'bg-muted text-muted-foreground',
    },
};

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'medium' });

/** Formats a "YYYY-MM-DD" date in local time, so it does not move a day. */
function formatDay(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00`));
}

function TimelineSkeleton() {
    return (
        <div className="flex flex-col gap-4">
            {Array.from({ length: 4 }, (_, index) => (
                <div key={index} className="flex gap-3">
                    <Skeleton className="size-8 rounded-full" />
                    <div className="flex flex-1 flex-col gap-1.5">
                        <Skeleton className="h-4 w-1/2" />
                        <Skeleton className="h-3 w-1/3" />
                    </div>
                </div>
            ))}
        </div>
    );
}

/**
 * History of the employee in the company, the latest first: hire,
 * dismissal, FEMO evaluations, absences, vulnerability groups and
 * documents. Loads after the page (deferred prop).
 */
export default function EmployeeTimelineCard({
    events,
}: {
    events?: TimelineEvent[];
}) {
    const [showAll, setShowAll] = useState(false);
    const visible = showAll ? events : events?.slice(0, INITIAL_EVENTS);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Historial</CardTitle>
                <CardDescription>
                    Trayectoria del empleado en la empresa
                </CardDescription>
            </CardHeader>
            <CardContent>
                {!events || !visible ? (
                    <TimelineSkeleton />
                ) : (
                    <>
                        <ol className="relative flex flex-col gap-5 before:absolute before:top-2 before:bottom-2 before:left-4 before:w-px before:bg-border">
                            {visible.map((event, index) => {
                                const { icon: Icon, className } =
                                    eventStyles[event.type];

                                return (
                                    <li
                                        key={`${event.type}-${event.date}-${index}`}
                                        className="relative flex gap-3"
                                    >
                                        <span
                                            className={cn(
                                                'z-10 flex size-8 shrink-0 items-center justify-center rounded-full ring-4 ring-card',
                                                className,
                                            )}
                                        >
                                            <Icon className="size-4" />
                                        </span>
                                        <div className="flex min-w-0 flex-1 flex-col gap-0.5 pt-1">
                                            <div className="flex flex-wrap items-baseline justify-between gap-x-3">
                                                <span className="text-sm font-medium">
                                                    {event.title}
                                                </span>
                                                <time
                                                    dateTime={event.date}
                                                    className="text-xs text-muted-foreground tabular-nums"
                                                >
                                                    {formatDay(event.date)}
                                                </time>
                                            </div>
                                            {event.detail && (
                                                <span className="text-sm text-muted-foreground">
                                                    {event.detail}
                                                </span>
                                            )}
                                            {event.documents.length > 0 && (
                                                <div className="flex flex-wrap gap-x-3 gap-y-1">
                                                    {event.documents.map(
                                                        (file) => (
                                                            <a
                                                                key={
                                                                    file.sha256
                                                                }
                                                                href={
                                                                    documentStorage(
                                                                        file.sha256,
                                                                    ).url
                                                                }
                                                                className="inline-flex max-w-full items-center gap-1 text-xs hover:underline"
                                                            >
                                                                <FileText className="size-3 shrink-0" />
                                                                <span className="truncate">
                                                                    {
                                                                        file.filename
                                                                    }
                                                                </span>
                                                            </a>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                        </div>
                                    </li>
                                );
                            })}
                        </ol>

                        {events.length > INITIAL_EVENTS && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="mt-4 w-full"
                                onClick={() => setShowAll(!showAll)}
                            >
                                {showAll
                                    ? 'Ver menos'
                                    : `Ver todo (${events.length})`}
                            </Button>
                        )}
                    </>
                )}
            </CardContent>
        </Card>
    );
}
