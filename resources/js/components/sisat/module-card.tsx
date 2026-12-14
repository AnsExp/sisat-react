import { ChevronDown, UserRound, UsersRound } from 'lucide-react';
import {
    ComplianceBar,
    ComplianceStatusLabel,
    formatPercentage,
} from '@/components/sisat/compliance-status';
import { Card } from '@/components/ui/card';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { cn } from '@/lib/utils';
import type { ActivityCompliance, Company, ModuleCompliance } from '@/types';
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import sisat from '@/routes/sisat';

type ModuleCardProps = {
    module: ModuleCompliance;
    /** Activities shown, after the status filter of the page. */
    activities: ActivityCompliance[];
    isOpen: boolean;
    onOpenChange: (isOpen: boolean) => void;
};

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
                            <span className="font-semibold">
                                {module.name}
                                <Button
                                    asChild
                                    className="ms-2 text-xs"
                                    variant={'outline'}
                                    size={'sm'}
                                >
                                    <Link href={sisat.module({ module })}>
                                        Ver detalles
                                    </Link>
                                </Button>
                            </span>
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
                                    <Link
                                        className="grid gap-2 px-4 py-3 sm:grid-cols-[1fr_12rem] sm:items-center sm:gap-6"
                                        href={sisat.activity({
                                            module,
                                            activity,
                                        })}
                                    >
                                        <div className="flex min-w-0 flex-col gap-1">
                                            <span className="text-sm font-medium">
                                                {activity.name}
                                            </span>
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
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </CollapsibleContent>
            </Collapsible>
        </Card>
    );
}
