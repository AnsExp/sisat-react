import { Link } from '@inertiajs/react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { cn } from '@/lib/utils';
import { module as sisatModule } from '@/routes/sisat';
import type { DashboardStats } from '@/types';

type ModuleComplianceChartProps = {
    modules: DashboardStats['modules'];
    className?: string;
};

/**
 * Progress of each SISAT module as a labelled bar: the names are too long
 * for a chart axis. Each row leads to its module.
 */
export default function ModuleComplianceChart({
    modules,
    className,
}: ModuleComplianceChartProps) {
    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Cumplimiento por módulo</CardTitle>
                <CardDescription>
                    Avance promedio de las actividades SISAT que aplican a la
                    empresa
                </CardDescription>
            </CardHeader>
            <CardContent>
                {modules.length === 0 ? (
                    <Empty className="p-6 md:p-6">
                        <EmptyDescription>
                            Ninguna actividad SISAT aplica a la empresa.
                        </EmptyDescription>
                    </Empty>
                ) : (
                    <ul className="flex flex-col gap-1">
                        {modules.map((module) => {
                            const progress = Math.round(module.progress);

                            return (
                                <li key={module.slug}>
                                    <Link
                                        href={sisatModule(module.slug)}
                                        className="grid gap-1.5 rounded-md px-2 py-1.5 hover:bg-muted/50"
                                    >
                                        <span className="flex items-baseline justify-between gap-3 text-sm">
                                            <span className="line-clamp-1">
                                                {module.name}
                                            </span>
                                            <span className="font-medium tabular-nums">
                                                {progress} %
                                            </span>
                                        </span>
                                        <span
                                            className="h-2 overflow-hidden rounded-full bg-muted"
                                            role="meter"
                                            aria-valuemin={0}
                                            aria-valuemax={100}
                                            aria-valuenow={progress}
                                            aria-label={module.name}
                                        >
                                            <span
                                                className="block h-full rounded-full bg-(--scale-2)"
                                                style={{
                                                    width: `${progress}%`,
                                                }}
                                            />
                                        </span>
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
