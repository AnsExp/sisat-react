import { IdCard, UserRound } from 'lucide-react';
import type { DiagnosedEmployee } from './types';

/**
 * Card with the employee a diagnosis dialog is about.
 */
export default function EmployeeSummary({
    employee,
}: {
    employee: DiagnosedEmployee;
}) {
    return (
        <div className="flex items-center gap-3 rounded-lg border bg-muted/40 p-3">
            <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <UserRound className="size-5" />
            </div>
            <div className="min-w-0">
                <p className="truncate font-medium">{employee.full_name}</p>
                <p className="flex items-center gap-1 text-xs text-muted-foreground">
                    <IdCard className="size-3.5" />
                    {employee.id_card} · {employee.workspace} ·{' '}
                    {employee.position}
                </p>
            </div>
        </div>
    );
}
