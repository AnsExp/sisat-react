import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { router } from '@inertiajs/react';
import { ShieldCheck, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { formatCaseDate } from '@/components/sisat/case-board/format';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type {
    ControlMeasure,
    ControlOption,
    ControlOptions,
    ControlRiskLevel,
} from './types';

const RED = 'border-destructive/40 bg-destructive/10 text-destructive';

const levelClassNames: Record<ControlRiskLevel, string> = {
    moderate: '',
    important: 'border-warning/40 bg-warning/10 text-warning',
    intolerable: RED,
};

function labelOf<T extends string>(
    options: ControlOption<T>[],
    value: T,
): string {
    return options.find((option) => option.value === value)?.label ?? '—';
}

type MeasuresTableProps = {
    module: SisatModule;
    activity: SisatActivity;
    options: ControlOptions;
    measures: ControlMeasure[];
    onDelete: (measure: ControlMeasure) => void;
};

/** Control measures; the state of each one is changed in its own row. */
export default function MeasuresTable({
    module,
    activity,
    options,
    measures,
    onDelete,
}: MeasuresTableProps) {
    const canRecord = useCanRecordActivity();
    const [savingId, setSavingId] = useState<number | null>(null);

    const changeState = (measure: ControlMeasure, state: string) => {
        router.post(
            sisat.result({ module, activity }).url,
            { step: 'state', result: { id: measure.id }, state },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSavingId(measure.id),
                onFinish: () => setSavingId(null),
                onError: (errors) =>
                    toast.error(
                        errors.state ??
                            errors['result.id'] ??
                            'No se pudo cambiar el estado.',
                    ),
            },
        );
    };

    if (measures.length === 0) {
        return (
            <Card>
                <CardContent className="flex flex-col items-center gap-2 px-6 py-6 text-center">
                    <div className="rounded-lg bg-muted p-3 text-muted-foreground">
                        <ShieldCheck className="size-5" />
                    </div>
                    <p className="font-medium">Aún no hay medidas de control</p>
                    {canRecord && (
                        <p className="text-sm text-muted-foreground">
                            Usa «Nueva medida» para registrar la primera.
                        </p>
                    )}
                </CardContent>
            </Card>
        );
    }

    return (
        <Card className="py-0">
            <CardContent className="px-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="px-5">
                                Peligro / riesgo
                            </TableHead>
                            <TableHead>Nivel</TableHead>
                            <TableHead>Jerarquía</TableHead>
                            <TableHead>Medida</TableHead>
                            <TableHead>Responsable</TableHead>
                            <TableHead>Plazo</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead className="px-5">
                                <span className="sr-only">Acciones</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {measures.map((measure) => (
                            <TableRow key={measure.id}>
                                <TableCell className="min-w-48 px-5 font-medium whitespace-normal">
                                    {measure.hazard}
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        variant="outline"
                                        className={
                                            levelClassNames[measure.level]
                                        }
                                    >
                                        {labelOf(options.levels, measure.level)}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    {labelOf(
                                        options.hierarchy,
                                        measure.hierarchy,
                                    )}
                                </TableCell>
                                <TableCell className="min-w-48 whitespace-normal">
                                    {measure.measure}
                                </TableCell>
                                <TableCell>{measure.owner}</TableCell>
                                <TableCell>
                                    <div className="flex items-center gap-2 tabular-nums">
                                        {formatCaseDate(measure.due)}
                                        {measure.is_overdue && (
                                            <Badge
                                                variant="outline"
                                                className={RED}
                                            >
                                                Vencida
                                            </Badge>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <Select
                                        value={measure.state}
                                        disabled={
                                            savingId === measure.id ||
                                            !canRecord
                                        }
                                        onValueChange={(state) =>
                                            changeState(measure, state)
                                        }
                                    >
                                        <SelectTrigger
                                            className="w-40"
                                            aria-label={`Estado de ${measure.measure}`}
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {options.states.map(
                                                ({ value, label }) => (
                                                    <SelectItem
                                                        key={value}
                                                        value={value}
                                                    >
                                                        {label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </TableCell>
                                <TableCell className="px-5 text-right">
                                    {canRecord && (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => onDelete(measure)}
                                            aria-label={`Eliminar ${measure.measure}`}
                                        >
                                            <Trash2 />
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    );
}
