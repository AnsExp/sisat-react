import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { Employee, WorkAptitude } from '@/types';

const aptitudeStyles: Record<WorkAptitude, string> = {
    fit: 'border-success/40 bg-success/10 text-success',
    fit_under_observation: 'border-info/40 bg-info/10 text-info',
    fit_with_restrictions: 'border-warning/40 bg-warning/10 text-warning',
    unfit: 'border-destructive/40 bg-destructive/10 text-destructive',
};

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'medium' });

/** Formats a "YYYY-MM-DD" date in local time, so it does not move a day. */
function formatDay(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00`));
}

/**
 * FEMO status of an employee: the aptitude of the last evaluation and the
 * date the next one is due, in red once it is pending. Needs the employee
 * loaded with its last FEMO date (withLastFemo / loadLastFemo). A dismissed
 * employee has no evaluation due: the date of dismissal shows instead.
 */
export default function FemoStatus({ employee }: { employee: Employee }) {
    if (employee.fired_at) {
        return (
            <div className="flex flex-col items-start gap-1">
                <Badge variant="outline" className="text-muted-foreground">
                    Despedido
                </Badge>
                <span className="text-xs text-muted-foreground">
                    el {formatDay(employee.fired_at)}
                </span>
            </div>
        );
    }

    if (!employee.last_femo_at || !employee.next_femo_at) {
        return (
            <div className="flex flex-col items-start gap-1">
                <Badge variant="outline" className="text-muted-foreground">
                    Sin evaluación
                </Badge>
                <span className="text-xs font-medium text-destructive">
                    Pendiente
                </span>
            </div>
        );
    }

    return (
        <div className="flex flex-col items-start gap-1">
            {employee.work_aptitude && (
                <Badge
                    variant="outline"
                    className={aptitudeStyles[employee.work_aptitude]}
                >
                    {employee.work_aptitude_label}
                </Badge>
            )}
            <span
                className={cn(
                    'text-xs whitespace-nowrap tabular-nums',
                    employee.femo_pending
                        ? 'font-medium text-destructive'
                        : 'text-muted-foreground',
                )}
            >
                {employee.femo_pending ? 'Vencida el' : 'Próxima'}{' '}
                {formatDay(employee.next_femo_at)}
            </span>
        </div>
    );
}
