import { useCan } from '@/hooks/use-can';
import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { index as employeesIndex } from '@/routes/employees';
import { index as femoIndex } from '@/routes/femo';
import type { DashboardStats } from '@/types';

function FemoState({
    label,
    count,
    className,
    href,
}: {
    label: string;
    count: number;
    className: string;
    /** The employees list with the same filter, if there is one. */
    href?: InertiaLinkProps['href'];
}) {
    const content = (
        <>
            <p className="text-sm font-medium">{label}</p>
            <p className="mt-1 text-3xl font-semibold tabular-nums">{count}</p>
            <p className="text-xs opacity-80">
                {count === 1 ? 'empleado' : 'empleados'}
                {href && ' · ver lista'}
            </p>
        </>
    );

    return href ? (
        <Link
            href={href}
            className={cn(
                'rounded-lg border p-4 transition-shadow hover:shadow-md',
                className,
            )}
        >
            {content}
        </Link>
    ) : (
        <div className={cn('rounded-lg border p-4', className)}>{content}</div>
    );
}

/**
 * Employees by the state of their FEMO evaluation today: pending (never
 * evaluated), expired, expiring in the next months and up to date. The
 * groups do not overlap.
 */
export default function FemoCard({ femo }: { femo: DashboardStats['femo'] }) {
    const can = useCan();
    const canOpen = can('read.femo');
    const total = femo.pending + femo.expired + femo.expiring + femo.up_to_date;
    const share = (count: number) => (total > 0 ? (count / total) * 100 : 0);
    const segments = [
        {
            key: 'up_to_date',
            count: femo.up_to_date,
            className: 'bg-success',
        },
        { key: 'expiring', count: femo.expiring, className: 'bg-warning' },
        { key: 'expired', count: femo.expired, className: 'bg-destructive' },
        {
            key: 'pending',
            count: femo.pending,
            className: 'bg-muted-foreground/50',
        },
    ];

    return (
        <Card className="gap-4">
            <CardHeader className="flex flex-row items-start justify-between gap-4">
                <div className="flex flex-col gap-1.5">
                    <CardTitle>Evaluaciones FEMO</CardTitle>
                    <CardDescription>
                        Estado de la evaluación médica de los empleados a hoy
                    </CardDescription>
                </div>
                {canOpen && (
                    <Link
                        href={femoIndex()}
                        className="inline-flex shrink-0 items-center gap-1 text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                    >
                        Ir a FEMO
                        <ArrowRight className="size-3" />
                    </Link>
                )}
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {total > 0 && (
                    <div className="flex flex-col gap-1.5">
                        <div className="flex items-baseline justify-between text-sm">
                            <span className="text-muted-foreground">
                                Cobertura con evaluación vigente
                            </span>
                            <span className="font-semibold tabular-nums">
                                {`${Math.round(share(femo.up_to_date + femo.expiring))} %`}
                            </span>
                        </div>
                        <div
                            className="flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-muted"
                            role="img"
                            aria-label={`${femo.up_to_date} al día, ${femo.expiring} por vencer, ${femo.expired} vencidas, ${femo.pending} pendientes`}
                        >
                            {segments
                                .filter((segment) => segment.count > 0)
                                .map((segment) => (
                                    <div
                                        key={segment.key}
                                        className={segment.className}
                                        style={{
                                            width: `${share(segment.count)}%`,
                                        }}
                                    />
                                ))}
                        </div>
                    </div>
                )}
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <FemoState
                        label="Pendientes"
                        count={femo.pending}
                        href={
                            canOpen
                                ? femoIndex({ query: { femo: 'pending' } })
                                : undefined
                        }
                        className="bg-muted text-muted-foreground"
                    />
                    <FemoState
                        label="Vencidas"
                        count={femo.expired}
                        href={
                            canOpen
                                ? femoIndex({ query: { femo: 'expired' } })
                                : undefined
                        }
                        className="border-destructive/40 bg-destructive/10 text-destructive"
                    />
                    <FemoState
                        label={`Por vencer en ${femo.expiring_months} meses`}
                        count={femo.expiring}
                        href={
                            canOpen
                                ? femoIndex({
                                      query: {
                                          femo: 'expiring',
                                          femo_months: femo.expiring_months,
                                      },
                                  })
                                : undefined
                        }
                        className="border-warning/40 bg-warning/10 text-warning"
                    />
                    <FemoState
                        label="Al día"
                        count={femo.up_to_date}
                        href={
                            canOpen
                                ? femoIndex({ query: { femo: 'up_to_date' } })
                                : undefined
                        }
                        className="border-success/40 bg-success/10 text-success"
                    />
                </div>
            </CardContent>
        </Card>
    );
}
