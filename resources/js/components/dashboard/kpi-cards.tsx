import { Activity, ClipboardCheck, TriangleAlert, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import type { DashboardKpi } from '@/types';

const kpiIcons: Record<string, LucideIcon> = {
    employees: Users,
    compliance: ClipboardCheck,
    activities: Activity,
    incidents: TriangleAlert,
};

export default function KpiCards({ kpis }: { kpis: DashboardKpi[] }) {
    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {kpis.map((kpi) => {
                const KpiIcon = kpiIcons[kpi.key] ?? Activity;

                return (
                    <Card key={kpi.key} className="gap-2">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardDescription>{kpi.title}</CardDescription>
                            <KpiIcon className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-semibold tabular-nums">
                                {kpi.value}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {kpi.hint}
                            </p>
                        </CardContent>
                    </Card>
                );
            })}
        </div>
    );
}
