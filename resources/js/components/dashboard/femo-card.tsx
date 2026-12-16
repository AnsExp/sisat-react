import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { index as femoIndex } from '@/routes/femo';
import type { DashboardStats } from '@/types';

function FemoState({
    label,
    count,
    className,
}: {
    label: string;
    count: number;
    className: string;
}) {
    return (
        <div className={cn('rounded-lg border p-4', className)}>
            <p className="text-sm font-medium">{label}</p>
            <p className="mt-1 text-3xl font-semibold tabular-nums">{count}</p>
            <p className="text-xs opacity-80">
                {count === 1 ? 'empleado' : 'empleados'}
            </p>
        </div>
    );
}

/**
 * Employees by the state of their FEMO evaluation today: pending, expiring
 * in the next months and up to date. The groups do not overlap.
 */
export default function FemoCard({ femo }: { femo: DashboardStats['femo'] }) {
    return (
        <Card className="gap-4">
            <CardHeader className="flex flex-row items-start justify-between gap-4">
                <div className="flex flex-col gap-1.5">
                    <CardTitle>Evaluaciones FEMO</CardTitle>
                    <CardDescription>
                        Estado de la evaluación médica de los empleados a hoy
                    </CardDescription>
                </div>
                <Link
                    href={femoIndex()}
                    className="inline-flex shrink-0 items-center gap-1 text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    Ir a FEMO
                    <ArrowRight className="size-3" />
                </Link>
            </CardHeader>
            <CardContent className="grid gap-3 sm:grid-cols-3">
                <FemoState
                    label="Pendientes"
                    count={femo.pending}
                    className="border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300"
                />
                <FemoState
                    label={`Por vencer en ${femo.expiring_months} meses`}
                    count={femo.expiring}
                    className="border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300"
                />
                <FemoState
                    label="Al día"
                    count={femo.up_to_date}
                    className="border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300"
                />
            </CardContent>
        </Card>
    );
}
