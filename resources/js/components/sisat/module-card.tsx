import { ChevronDown, Eye, Lock, UserRound, UsersRound } from 'lucide-react';
import {
    ComplianceBar,
    ComplianceStatusLabel,
    formatPercentage,
} from '@/components/sisat/compliance-status';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { useCan } from '@/hooks/use-can';
import { cn } from '@/lib/utils';
import type { ActivityCompliance, ModuleCompliance } from '@/types';
import { Link } from '@inertiajs/react';
import sisat from '@/routes/sisat';

type ModuleCardProps = {
    module: ModuleCompliance;
    /** Activities shown, after the status filter of the page. */
    activities: ActivityCompliance[];
    isOpen: boolean;
    onOpenChange: (isOpen: boolean) => void;
};

const rowClassName =
    'grid gap-2 px-4 py-3 sm:grid-cols-[1fr_12rem] sm:items-center sm:gap-6';

/**
 * An activity of the module. The ones the user supports are marked as
 * read-only, and the ones of other staff as locked.
 */
function ActivityRow({ activity }: { activity: ActivityCompliance }) {
    const can = useCan();
    const isStaff = can('update.sisat-medical') || can('update.sisat-security');

    return (
        <>
            <div className="flex min-w-0 flex-col gap-1">
                <span className="text-sm font-medium">{activity.name}</span>
                {activity.responsable && (
                    <span className="flex items-start gap-1 text-xs text-muted-foreground">
                        <UserRound className="mt-px size-3.5 shrink-0" />
                        {activity.responsable}
                        {activity.support && (
                            <>
                                <UsersRound className="mt-px size-3.5 shrink-0" />
                                {activity.support}
                            </>
                        )}
                    </span>
                )}
                {activity.access === 'locked' && (
                    <Badge variant="outline">
                        <Lock />
                        Bloqueada para su rol
                    </Badge>
                )}
                {activity.access === 'view' && isStaff && (
                    <Badge variant="secondary">
                        <Eye />
                        Apoyo: solo lectura
                    </Badge>
                )}
            </div>
            <div className="flex flex-col gap-1.5">
                <div className="flex items-center justify-between gap-2">
                    <ComplianceStatusLabel status={activity.status} />
                    <span className="text-sm font-medium tabular-nums">
                        {formatPercentage(activity.progress)}
                    </span>
                </div>
                <ComplianceBar
                    progress={activity.progress}
                    status={activity.status}
                />
            </div>
        </>
    );
}

/**
 * A SISAT module with its progress and, when opened, its activities.
 */
export default function ModuleCard({
    module,
    activities,
    isOpen,
    onOpenChange,
}: ModuleCardProps) {
    const total = module.activities.length;

    return (
        <Card id={`modulo-${module.slug}`} className="scroll-mt-4 gap-0 py-0">
            <Collapsible open={isOpen} onOpenChange={onOpenChange}>
                <CollapsibleTrigger className="flex w-full flex-col gap-3 rounded-xl p-4 text-left hover:bg-accent/50">
                    <div className="flex w-full items-start justify-between gap-4">
                        <div className="flex min-w-0 flex-col gap-1">
                            <span className="font-semibold">{module.name}</span>
                            <span className="text-sm text-muted-foreground">
                                {module.completed} de {total}{' '}
                                {total === 1
                                    ? 'actividad completada'
                                    : 'actividades completadas'}
                                {module.notApplicable > 0 &&
                                    ` · ${module.notApplicable} no aplican`}
                            </span>
                        </div>
                        <div className="flex shrink-0 items-center gap-3">
                            <div className="flex flex-col items-end gap-0.5">
                                <span className="text-lg font-semibold tabular-nums">
                                    {formatPercentage(module.progress)}
                                </span>
                                <ComplianceStatusLabel status={module.status} />
                            </div>
                            <ChevronDown
                                className={cn(
                                    'size-4 text-muted-foreground transition-transform',
                                    isOpen && 'rotate-180',
                                )}
                            />
                        </div>
                    </div>
                    <ComplianceBar
                        progress={module.progress}
                        status={module.status}
                    />
                </CollapsibleTrigger>

                <CollapsibleContent>
                    {activities.length === 0 ? (
                        <p className="border-t px-4 py-6 text-center text-sm text-muted-foreground">
                            Ninguna actividad de este módulo tiene el estado
                            elegido.
                        </p>
                    ) : (
                        <ul className="divide-y border-t">
                            {activities.map((activity) => (
                                <li key={activity.id}>
                                    {activity.access === 'locked' ? (
                                        <div
                                            className={cn(
                                                rowClassName,
                                                'text-muted-foreground',
                                            )}
                                        >
                                            <ActivityRow activity={activity} />
                                        </div>
                                    ) : (
                                        <Link
                                            className={cn(
                                                rowClassName,
                                                'hover:bg-accent/50',
                                            )}
                                            href={sisat.activity({
                                                module,
                                                activity,
                                            })}
                                        >
                                            <ActivityRow activity={activity} />
                                        </Link>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </CollapsibleContent>
            </Collapsible>
        </Card>
    );
}
