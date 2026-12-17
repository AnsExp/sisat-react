import { CalendarDays, Pencil, Repeat, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { HolidayInYear } from '@/types';

type HolidayDetailDialogProps = {
    /** Holidays of the day clicked; the dialog is closed while empty. */
    holidays: HolidayInYear[];
    onClose: () => void;
    canUpdate: boolean;
    canDestroy: boolean;
    onEdit: (holiday: HolidayInYear) => void;
    onDelete: (holiday: HolidayInYear) => void;
};

const dayFormatter = new Intl.DateTimeFormat('es', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

/** Formats a YYYY-MM-DD date without moving it by the time zone. */
function formatDay(date: string): string {
    return dayFormatter.format(new Date(`${date}T00:00:00`));
}

/**
 * The holiday of a day: its name, when it repeats and whom it applies to,
 * with the actions to edit or delete it when the company can. Those of
 * every company are read only.
 */
export default function HolidayDetailDialog({
    holidays,
    onClose,
    canUpdate,
    canDestroy,
    onEdit,
    onDelete,
}: HolidayDetailDialogProps) {
    const day = holidays[0]?.occurs_on;

    return (
        <Dialog
            open={holidays.length > 0}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <CalendarDays className="size-5 text-muted-foreground" />
                        <span className="first-letter:uppercase">
                            {day && formatDay(day)}
                        </span>
                    </DialogTitle>
                    <DialogDescription>Día festivo</DialogDescription>
                </DialogHeader>

                <div className="grid gap-3">
                    {holidays.map((holiday) => (
                        <div
                            key={holiday.id}
                            className="grid gap-2 rounded-lg border p-3"
                        >
                            <div className="flex items-start justify-between gap-2">
                                <p className="font-medium">{holiday.name}</p>
                                {holiday.global ? (
                                    <Badge className="bg-rose-600 text-white dark:bg-rose-500">
                                        Todas las empresas
                                    </Badge>
                                ) : (
                                    <Badge className="bg-sky-600 text-white dark:bg-sky-500">
                                        Esta empresa
                                    </Badge>
                                )}
                            </div>
                            <p className="flex items-center gap-1.5 text-sm text-muted-foreground">
                                <Repeat className="size-3.5" />
                                {holiday.once
                                    ? 'Solo en esta fecha'
                                    : `Cada año desde ${holiday.date.slice(0, 4)}`}
                            </p>
                            {holiday.global && (
                                <p className="text-xs text-muted-foreground">
                                    Es un feriado de todas las empresas: no se
                                    puede cambiar desde aquí.
                                </p>
                            )}
                            {holiday.can_manage &&
                                (canUpdate || canDestroy) && (
                                    <DialogFooter className="mt-1">
                                        {canDestroy && (
                                            <Button
                                                variant="outline"
                                                className="text-destructive hover:text-destructive"
                                                onClick={() =>
                                                    onDelete(holiday)
                                                }
                                            >
                                                <Trash2 />
                                                Eliminar
                                            </Button>
                                        )}
                                        {canUpdate && (
                                            <Button
                                                onClick={() => onEdit(holiday)}
                                            >
                                                <Pencil />
                                                Editar
                                            </Button>
                                        )}
                                    </DialogFooter>
                                )}
                        </div>
                    ))}
                </div>
            </DialogContent>
        </Dialog>
    );
}
