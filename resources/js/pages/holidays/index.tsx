import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import HolidayController from '@/actions/App/Http/Controllers/HolidayController';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import Heading from '@/components/heading';
import HolidayDetailDialog from '@/components/holidays/holiday-detail-dialog';
import HolidayFormDialog from '@/components/holidays/holiday-form-dialog';
import YearCalendar from '@/components/holidays/year-calendar';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import { index as holidaysIndex } from '@/routes/holidays';
import info from '@/routes/info';
import type { HolidayInYear } from '@/types';

type IndexProps = {
    year: number;
    /** Years the paginator can reach, in order. */
    years: number[];
    holidays: HolidayInYear[];
};

function isWeekend(date: string): boolean {
    const day = new Date(`${date}T00:00:00`).getDay();

    return day === 0 || day === 6;
}

function LegendItem({
    className,
    label,
}: {
    className: string;
    label: string;
}) {
    return (
        <span className="flex items-center gap-1.5">
            <span className={`size-3 rounded-sm ${className}`} aria-hidden />
            {label}
        </span>
    );
}

/**
 * Holidays of the current company in a year, on a calendar: those of every
 * company (read only) and its own. They are not working days in the legal
 * terms.
 */
export default function Index({ year, years, holidays }: IndexProps) {
    const { currentCompany } = usePage().props;
    const can = useCan();
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [holidayToEdit, setHolidayToEdit] = useState<HolidayInYear | null>(
        null,
    );
    const [formDate, setFormDate] = useState<string | null>(null);
    const [dayHolidays, setDayHolidays] = useState<HolidayInYear[]>([]);
    const [holidayToDelete, setHolidayToDelete] =
        useState<HolidayInYear | null>(null);

    setLayoutProps({
        breadcrumbs: [
            ...(currentCompany
                ? [
                      {
                          title: currentCompany.name,
                          href: info.show(),
                          permission: 'read.company-info',
                      },
                  ]
                : []),
            { title: 'Días festivos', href: holidaysIndex() },
        ],
    });

    const holidaysByDay = useMemo(() => {
        const byDay = new Map<string, HolidayInYear[]>();

        for (const holiday of holidays) {
            byDay.set(holiday.occurs_on, [
                ...(byDay.get(holiday.occurs_on) ?? []),
                holiday,
            ]);
        }

        return byDay;
    }, [holidays]);

    const goToYear = (target: number) =>
        router.get(
            holidaysIndex({ query: { year: target } }),
            {},
            { preserveScroll: true, preserveState: true },
        );
    const openForm = (holiday: HolidayInYear | null, date?: string) => {
        setDayHolidays([]);
        setHolidayToEdit(holiday);
        setFormDate(date ?? null);
        setIsFormOpen(true);
    };

    // Local date, so it does not move a day in the evening (UTC).
    const todayDate = new Date().toLocaleDateString('en-CA');
    const defaultDate =
        formDate ??
        (todayDate.startsWith(`${year}-`) ? todayDate : `${year}-01-01`);
    const ownCount = holidays.filter((holiday) => !holiday.global).length;
    const workingDaysOff = holidaysByDay.size
        ? [...holidaysByDay.keys()].filter((day) => !isWeekend(day)).length
        : 0;
    const isFirstYear = year <= years[0];
    const isLastYear = year >= years[years.length - 1];

    return (
        <>
            <Head title="Días festivos" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Días festivos"
                        description="Días que no cuentan como hábiles en los plazos legales, como el aviso de accidentes al IESS"
                    />
                </div>

                <div className="flex flex-col gap-3 rounded-xl border bg-card p-3 sm:flex-row sm:items-center sm:justify-between">
                    <nav
                        className="flex items-center gap-2"
                        aria-label="Cambiar de año"
                    >
                        <Button
                            variant="outline"
                            size="icon"
                            disabled={isFirstYear}
                            onClick={() => goToYear(year - 1)}
                            aria-label={`Año ${year - 1}`}
                        >
                            <ChevronLeft />
                        </Button>
                        <span className="w-16 text-center text-lg font-semibold tabular-nums">
                            {year}
                        </span>
                        <Button
                            variant="outline"
                            size="icon"
                            disabled={isLastYear}
                            onClick={() => goToYear(year + 1)}
                            aria-label={`Año ${year + 1}`}
                        >
                            <ChevronRight />
                        </Button>
                        {year !== new Date().getFullYear() && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() =>
                                    goToYear(new Date().getFullYear())
                                }
                            >
                                Hoy
                            </Button>
                        )}
                    </nav>

                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
                        <span>
                            {holidays.length}{' '}
                            {holidays.length === 1
                                ? 'día festivo'
                                : 'días festivos'}
                            , {workingDaysOff} de lunes a viernes
                        </span>
                        <LegendItem
                            className="bg-destructive"
                            label="Todas las empresas"
                        />
                        <LegendItem
                            className="bg-info"
                            label={`Esta empresa (${ownCount})`}
                        />
                    </div>
                </div>

                <YearCalendar
                    year={year}
                    holidaysByDay={holidaysByDay}
                    canClickFreeDays={can('store.holidays')}
                    onDayClick={(day, dayList) =>
                        dayList.length > 0
                            ? setDayHolidays(dayList)
                            : openForm(null, day)
                    }
                />
            </div>

            <HolidayDetailDialog
                holidays={dayHolidays}
                onClose={() => setDayHolidays([])}
                canUpdate={can('update.holidays')}
                canDestroy={can('destroy.holidays')}
                onEdit={(holiday) => openForm(holiday)}
                onDelete={(holiday) => {
                    setDayHolidays([]);
                    setHolidayToDelete(holiday);
                }}
            />

            <HolidayFormDialog
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                holiday={holidayToEdit}
                defaultDate={defaultDate}
            />

            {holidayToDelete && (
                <ConfirmDeleteDialog
                    form={HolidayController.destroy.form(holidayToDelete.id)}
                    open={holidayToDelete !== null}
                    onOpenChange={(open) => !open && setHolidayToDelete(null)}
                    title="Eliminar día festivo"
                    description={
                        holidayToDelete.once
                            ? `Se eliminará «${holidayToDelete.name}».`
                            : `Se eliminará «${holidayToDelete.name}» de todos los años, no solo de ${year}.`
                    }
                />
            )}
        </>
    );
}
