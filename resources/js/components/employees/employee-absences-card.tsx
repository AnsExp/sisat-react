import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarOff } from 'lucide-react';
import { formatDays } from '@/components/absences/absence-format';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
} from '@/components/ui/empty';
import { formatRange } from '@/components/vulnerability-groups/date-range';
import { employee as absencesOfEmployee } from '@/routes/absences';
import type { Absence, Employee } from '@/types';

export type EmployeeAbsences = {
    summary: {
        year: number;
        absences: number;
        days: number;
        medical_days: number;
    };
    /** The most recent absences, the latest first. */
    latest: Absence[];
};

function SummaryValue({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex flex-col rounded-lg bg-muted/50 px-3 py-2">
            <span className="text-lg font-semibold tabular-nums">{value}</span>
            <span className="text-xs text-muted-foreground">{label}</span>
        </div>
    );
}

/**
 * Absences of the employee this year and the most recent ones, with a link
 * to all of them, where they are registered, edited and deleted.
 */
export default function EmployeeAbsencesCard({
    employee,
    absences,
}: {
    employee: Employee;
    absences: EmployeeAbsences;
}) {
    const { summary, latest } = absences;

    return (
        <Card className="h-fit">
            <CardHeader>
                <CardTitle>Ausencias</CardTitle>
                <CardDescription>
                    Días que no trabajó en {summary.year}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <div className="grid grid-cols-3 gap-2">
                    <SummaryValue
                        label="ausencias"
                        value={String(summary.absences)}
                    />
                    <SummaryValue
                        label="días perdidos"
                        value={String(summary.days)}
                    />
                    <SummaryValue
                        label="por causa médica"
                        value={String(summary.medical_days)}
                    />
                </div>

                {latest.length === 0 ? (
                    <Empty className="border p-6 md:p-6">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <CalendarOff />
                            </EmptyMedia>
                            <EmptyDescription>
                                No tiene ausencias registradas.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {latest.map((absence) => (
                            <li
                                key={absence.id}
                                className="flex flex-col gap-1 px-3 py-2.5"
                            >
                                <div className="flex items-center justify-between gap-2 text-sm">
                                    <span className="tabular-nums">
                                        {formatRange({
                                            from: absence.starts_on,
                                            to: absence.ends_on,
                                        })}
                                    </span>
                                    <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                                        {formatDays(absence.days)}
                                    </span>
                                </div>
                                <div className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                    <span>{absence.cause_label}</span>
                                    {absence.is_medical && (
                                        <Badge variant="secondary">
                                            Médica
                                        </Badge>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <Link
                    href={absencesOfEmployee(employee.key)}
                    className="inline-flex items-center gap-1 self-end text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    Ver y gestionar sus ausencias
                    <ArrowRight className="size-3" />
                </Link>
            </CardContent>
        </Card>
    );
}
