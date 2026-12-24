import { Deferred, Head, setLayoutProps } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { formatDays } from '@/components/absences/absence-format';
import AbsenceFormDialog from '@/components/absences/absence-form-dialog';
import AbsencesTable from '@/components/absences/absences-table';
import Heading from '@/components/heading';
import TableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import {
    employee as absencesOfEmployee,
    index as absencesIndex,
} from '@/routes/absences';
import type {
    Absence,
    AbsenceCauseOption,
    Employee as EmployeeType,
    Paginated,
} from '@/types';

type EmployeeProps = {
    employee: EmployeeType;
    causes: AbsenceCauseOption[];
    summary: {
        year: number;
        absences: number;
        days: number;
        medical_days: number;
    };
    data?: Paginated<Absence>;
};

function SummaryTile({ label, value }: { label: string; value: string }) {
    return (
        <Card className="py-4">
            <CardContent className="flex flex-col px-4">
                <span className="text-sm text-muted-foreground">{label}</span>
                <span className="text-2xl font-semibold tabular-nums">
                    {value}
                </span>
            </CardContent>
        </Card>
    );
}

/**
 * Absences of one employee, the latest first, with the days lost this year
 * and the form to register a new one.
 */
export default function Employee({
    employee,
    causes,
    summary,
    data,
}: EmployeeProps) {
    const can = useCan();
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Ausentismo', href: absencesIndex() },
            {
                title: employee.full_name,
                href: absencesOfEmployee(employee.key),
            },
        ],
    });

    return (
        <>
            <Head title={`Ausencias de ${employee.full_name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title={employee.full_name}
                        description={`Cédula ${employee.id_card} · ${employee.workspace?.name ?? 'Sin área'} · ${employee.position?.name ?? 'Sin puesto'}`}
                    />
                    {can('store.absences') && (
                        <AbsenceFormDialog
                            causes={causes}
                            employee={employee}
                            open={isCreateDialogOpen}
                            onOpenChange={setIsCreateDialogOpen}
                            trigger={
                                <Button>
                                    <Plus />
                                    Registrar ausencia
                                </Button>
                            }
                        />
                    )}
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <SummaryTile
                        label={`Ausencias en ${summary.year}`}
                        value={String(summary.absences)}
                    />
                    <SummaryTile
                        label={`Días perdidos en ${summary.year}`}
                        value={formatDays(summary.days)}
                    />
                    <SummaryTile
                        label={`Por causa médica en ${summary.year}`}
                        value={formatDays(summary.medical_days)}
                    />
                </div>

                <Deferred data="data" fallback={<TableSkeleton />}>
                    {data && (
                        <AbsencesTable
                            absences={data}
                            causes={causes}
                            employee={employee}
                            emptyMessage="El empleado no tiene ausencias registradas."
                        />
                    )}
                </Deferred>
            </div>
        </>
    );
}
