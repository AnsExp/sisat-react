import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { CalendarDays, Check, Trash2, TriangleAlert, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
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
import { cn } from '@/lib/utils';
import { longMonth, shortMonth } from './format';
import type { ScheduleItem, ScheduleMonth } from './types';

type ScheduleTableProps = {
    items: ScheduleItem[];
    itemLabel: string;
    /** YYYY-MM */
    currentMonth: string;
    onOpen: (item: ScheduleItem, month: ScheduleMonth) => void;
    onDelete: (item: ScheduleItem) => void;
};

const marks = {
    conforming: {
        label: 'Conforme',
        icon: Check,
        className: 'border-success bg-success text-white',
    },
    nonconforming: {
        label: 'Con no conformidades',
        icon: TriangleAlert,
        className: 'border-warning bg-warning text-white dark:text-black',
    },
    late: {
        label: 'Atrasada',
        icon: X,
        className: 'border-destructive bg-destructive text-white',
    },
    due: {
        label: 'Pendiente este mes',
        icon: null,
        className: 'border-2 border-info',
    },
    future: { label: 'Programada', icon: null, className: 'bg-muted' },
} as const;

/** Look of a scheduled month; null when nothing is due in it. */
function markOf({ state, verification }: ScheduleMonth) {
    if (state === 'none') {
        return null;
    }

    if (state === 'done') {
        return verification && marks[verification.outcome];
    }

    return marks[state];
}

/** Items of the schedule with one cell per month of the year. */
export default function ScheduleTable({
    items,
    itemLabel,
    currentMonth,
    onOpen,
    onDelete,
}: ScheduleTableProps) {
    const canRecord = useCanRecordActivity();

    if (items.length === 0) {
        return (
            <Empty>
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <CalendarDays />
                    </EmptyMedia>
                    <EmptyTitle>El cronograma está vacío</EmptyTitle>
                    {canRecord && (
                        <EmptyDescription>
                            Usa «Agregar {itemLabel.toLowerCase()}» para crear
                            el primer ítem.
                        </EmptyDescription>
                    )}
                </EmptyHeader>
            </Empty>
        );
    }

    return (
        <>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="px-5">{itemLabel}</TableHead>
                        {items[0].months.map(({ month }) => (
                            <TableHead
                                key={month}
                                className={cn(
                                    'px-1 text-center capitalize',
                                    month === currentMonth &&
                                        'font-bold text-foreground underline underline-offset-4',
                                )}
                            >
                                {shortMonth(month)}
                            </TableHead>
                        ))}
                        <TableHead className="px-5">
                            <span className="sr-only">Acciones</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {items.map((item) => (
                        <TableRow key={item.id}>
                            <TableCell className="px-5">
                                <p className="font-medium">{item.name}</p>
                                <p className="text-xs text-muted-foreground">
                                    {item.frequency_label}
                                </p>
                            </TableCell>
                            {item.months.map((month) => (
                                <TableCell
                                    key={month.month}
                                    className="px-1 text-center"
                                >
                                    <MonthMark
                                        item={item}
                                        month={month}
                                        canOpen={
                                            canRecord || !!month.verification
                                        }
                                        onOpen={() => onOpen(item, month)}
                                    />
                                </TableCell>
                            ))}
                            <TableCell className="px-5 text-right">
                                {canRecord && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => onDelete(item)}
                                        aria-label={`Eliminar ${item.name}`}
                                    >
                                        <Trash2 />
                                    </Button>
                                )}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>

            <div className="flex flex-col gap-2 border-t px-5 py-4 text-xs text-muted-foreground">
                <ul className="flex flex-wrap gap-x-4 gap-y-2">
                    {Object.values(marks).map((mark) => (
                        <li
                            key={mark.label}
                            className="flex items-center gap-1.5"
                        >
                            <Mark mark={mark} className="size-4" />
                            {mark.label}
                        </li>
                    ))}
                </ul>
                <p>
                    {canRecord
                        ? 'Haz clic en un mes programado que ya llegó para registrar o ver su verificación.'
                        : 'Haz clic en un mes verificado para ver su verificación.'}
                </p>
            </div>
        </>
    );
}

type MonthMarkProps = {
    item: ScheduleItem;
    month: ScheduleMonth;
    /** Whether there is a verification to see or to record. */
    canOpen: boolean;
    onOpen: () => void;
};

/** Mark of a month: a button once the month arrives, if it can be opened. */
function MonthMark({ item, month, canOpen, onOpen }: MonthMarkProps) {
    const mark = markOf(month);

    if (mark === null) {
        return null;
    }

    const label = `${item.name}, ${longMonth(month.month)}: ${mark.label}`;

    if (month.state === 'future' || !canOpen) {
        return (
            <span
                role="img"
                aria-label={label}
                title={label}
                className="inline-flex align-middle"
            >
                <Mark mark={mark} className="size-6" />
            </span>
        );
    }

    return (
        <Button
            variant="ghost"
            size="icon"
            type="button"
            onClick={onOpen}
            aria-label={label}
            title={label}
            className="size-6 rounded-sm align-middle"
        >
            <Mark mark={mark} className="size-6" />
        </Button>
    );
}

type MarkProps = {
    mark: (typeof marks)[keyof typeof marks];
    className?: string;
};

function Mark({ mark, className }: MarkProps) {
    const Icon = mark.icon;

    return (
        <span
            aria-hidden
            className={cn(
                'flex items-center justify-center rounded-sm border',
                mark.className,
                className,
            )}
        >
            {Icon && <Icon className="size-3" />}
        </span>
    );
}
