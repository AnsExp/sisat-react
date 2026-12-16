import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { Employee, WorkAptitude } from '@/types';

const aptitudeStyles: Record<WorkAptitude, string> = {
    fit: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    fit_under_observation:
        'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300',
    fit_with_restrictions:
        'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
    unfit: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300',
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
