import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { router } from '@inertiajs/react';
import { Fragment, useState } from 'react';
import type { ReactNode } from 'react';
import { ListChecks, Paperclip, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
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
import type { ChecklistItem, ChecklistStep } from './types';

type StepChecklistTableProps = {
    module: SisatModule;
    activity: SisatActivity;
    steps: ChecklistStep[];
    items: ChecklistItem[];
    /** Title of the first column: "GES", "Puesto"... */
    label: string;
    emptyTitle: string;
    emptyDescription: string;
    /** Called with the item whose evidences are shown. */
    onEvidences: (item: ChecklistItem) => void;
    /** Called with the item to remove; only for items entered here. */
    onDelete?: (item: ChecklistItem) => void;
    /** Extra column after the steps, for data only one activity has. */
    extraColumn?: ChecklistExtraColumn;
};

export type ChecklistExtraColumn = {
    label: string;
    cell: (item: ChecklistItem) => ReactNode;
};

const reachedAtFormatter = new Intl.DateTimeFormat('es', {
    dateStyle: 'short',
    timeStyle: 'short',
});

function isChecked(item: ChecklistItem, step: ChecklistStep): boolean {
    return item.stages[step.value] != null;
}

/**
 * A step can change when the previous one is checked and the next one is
 * not, so an item never has a step without the previous ones.
 */
function canToggle(
    item: ChecklistItem,
    steps: ChecklistStep[],
    index: number,
): boolean {
    const previous = steps[index - 1];
    const next = steps[index + 1];

    return (
        (!previous || isChecked(item, previous)) &&
        (!next || !isChecked(item, next))
    );
}

/**
 * Table of the checklist: one row per item and a checkbox per step. Each
 * change is saved at once; the rows can be grouped under a heading.
 */
export default function StepChecklistTable({
    module,
    activity,
    steps,
    items,
    label,
    emptyTitle,
    emptyDescription,
    onEvidences,
    onDelete,
    extraColumn,
}: StepChecklistTableProps) {
    const canRecord = useCanRecordActivity();
    const [savingItemId, setSavingItemId] = useState<number | null>(null);
    const columnCount = steps.length + (extraColumn ? 3 : 2);

    const toggle = (
        item: ChecklistItem,
        step: ChecklistStep,
        checked: boolean,
    ) => {
        router.post(
            sisat.result({ module, activity }).url,
            {
                step: 'toggle',
                result: { id: item.id },
                stage: step.value,
                checked,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSavingItemId(item.id),
                onFinish: () => setSavingItemId(null),
                onError: (errors) =>
                    toast.error(
                        errors.stage ??
                            errors['result.id'] ??
                            'No se pudo guardar el paso.',
                    ),
            },
        );
    };

    return (
        <Card className="gap-0 py-0">
            <CardHeader className="flex flex-row items-center justify-between gap-4 border-b px-5 py-4">
                <div className="flex flex-col gap-1">
                    <CardTitle>Pasos por {label.toLowerCase()}</CardTitle>
                    <CardDescription>
                        {canRecord
                            ? 'Los pasos se marcan en orden y se desmarcan desde el último.'
                            : 'Avance de cada paso.'}
                    </CardDescription>
                </div>
                <Badge variant="secondary">Lista</Badge>
            </CardHeader>

            <CardContent className="px-0">
                {items.length === 0 ? (
                    <Empty>
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <ListChecks />
                            </EmptyMedia>
                            <EmptyTitle>{emptyTitle}</EmptyTitle>
                            <EmptyDescription>
                                {emptyDescription}
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-5">{label}</TableHead>
                                {steps.map((step) => (
                                    <TableHead
                                        key={step.value}
                                        className="px-3 text-center whitespace-normal"
                                    >
                                        {step.label}
                                    </TableHead>
                                ))}
                                {extraColumn && (
                                    <TableHead className="px-3">
                                        {extraColumn.label}
                                    </TableHead>
                                )}
                                <TableHead className="px-5">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {items.map((item, index) => {
                                const startsGroup =
                                    item.group !== null &&
                                    item.group !== items[index - 1]?.group;

                                return (
                                    <Fragment key={item.id}>
                                        {startsGroup && (
                                            <TableRow className="bg-muted/50 hover:bg-muted/50">
                                                <TableCell
                                                    colSpan={columnCount}
                                                    className="px-5 font-semibold"
                                                >
                                                    {item.group}
                                                </TableCell>
                                            </TableRow>
                                        )}
                                        <TableRow>
                                            <TableCell className="px-5 font-medium">
                                                {item.name}
                                            </TableCell>
                                            {steps.map((step, stepIndex) => {
                                                const reachedAt =
                                                    item.stages[step.value];

                                                return (
                                                    <TableCell
                                                        key={step.value}
                                                        className="px-3 text-center"
                                                    >
                                                        <Checkbox
                                                            checked={isChecked(
                                                                item,
                                                                step,
                                                            )}
                                                            disabled={
                                                                !canRecord ||
                                                                savingItemId ===
                                                                    item.id ||
                                                                !canToggle(
                                                                    item,
                                                                    steps,
                                                                    stepIndex,
                                                                )
                                                            }
                                                            onCheckedChange={(
                                                                checked,
                                                            ) =>
                                                                toggle(
                                                                    item,
                                                                    step,
                                                                    checked ===
                                                                        true,
                                                                )
                                                            }
                                                            title={
                                                                reachedAt
                                                                    ? `Marcado el ${reachedAtFormatter.format(new Date(reachedAt))}`
                                                                    : undefined
                                                            }
                                                            aria-label={`${item.name}: ${step.label}`}
                                                        />
                                                    </TableCell>
                                                );
                                            })}
                                            {extraColumn && (
                                                <TableCell className="px-3">
                                                    {extraColumn.cell(item)}
                                                </TableCell>
                                            )}
                                            <TableCell className="px-5">
                                                <div className="flex justify-end gap-1">
                                                    {(canRecord ||
                                                        item.evidences.length >
                                                            0) && (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                onEvidences(
                                                                    item,
                                                                )
                                                            }
                                                            title="Evidencias"
                                                        >
                                                            <Paperclip />
                                                            {item.evidences
                                                                .length > 0 && (
                                                                <span className="tabular-nums">
                                                                    {
                                                                        item
                                                                            .evidences
                                                                            .length
                                                                    }
                                                                </span>
                                                            )}
                                                            <span className="sr-only">
                                                                Evidencias de{' '}
                                                                {item.name}
                                                            </span>
                                                        </Button>
                                                    )}
                                                    {onDelete && (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            className="text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                                            title="Eliminar"
                                                            aria-label={`Eliminar ${item.name}`}
                                                            onClick={() =>
                                                                onDelete(item)
                                                            }
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    </Fragment>
                                );
                            })}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
