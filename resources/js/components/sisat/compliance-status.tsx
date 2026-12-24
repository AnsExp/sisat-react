import { CircleCheck, CircleDashed, CircleDot } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Progress } from '@/components/ui/progress';
import { cn } from '@/lib/utils';
import type { ComplianceStatus } from '@/types';

export const complianceStatuses: Record<
    ComplianceStatus,
    { label: string; icon: LucideIcon; text: string; bar: string }
> = {
    completed: {
        label: 'Completada',
        icon: CircleCheck,
        text: 'text-emerald-700 dark:text-emerald-400',
        bar: 'bg-emerald-600 dark:bg-emerald-500',
    },
    in_progress: {
        label: 'En curso',
        icon: CircleDot,
        text: 'text-amber-700 dark:text-amber-400',
        bar: 'bg-amber-500 dark:bg-amber-400',
    },
    pending: {
        label: 'Pendiente',
        icon: CircleDashed,
        text: 'text-muted-foreground',
        bar: 'bg-muted-foreground/40',
    },
};

/**
 * Status of an activity or module: always icon and label, never color alone.
 */
export function ComplianceStatusLabel({
    status,
    className,
}: {
    status: ComplianceStatus;
    className?: string;
}) {
    const { label, icon: Icon, text } = complianceStatuses[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 text-xs font-medium whitespace-nowrap',
                text,
                className,
            )}
        >
            <Icon className="size-3.5" />
            {label}
        </span>
    );
}

/**
 * Horizontal bar with the percentage completed (0 to 100).
 */
export function ComplianceBar({
    progress,
    status,
    className,
}: {
    progress: number;
    status: ComplianceStatus;
    className?: string;
}) {
    return (
        <Progress
            value={Math.min(Math.max(progress, 0), 100)}
            className={cn('bg-muted', className)}
            indicatorProps={{ className: complianceStatuses[status].bar }}
        />
    );
}

export function formatPercentage(value: number): string {
    return `${value.toLocaleString('es', { maximumFractionDigits: 1 })} %`;
}
