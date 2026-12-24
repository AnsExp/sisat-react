import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import type { HolidayInYear } from '@/types';

type YearCalendarProps = {
    year: number;
    /** Holidays of the year, by the day they fall (YYYY-MM-DD). */
    holidaysByDay: Map<string, HolidayInYear[]>;
    /** Called with the day clicked and its holidays (empty on a free day). */
    onDayClick: (day: string, holidays: HolidayInYear[]) => void;
    /** Whether a free day can be clicked, to register a holiday on it. */
    canClickFreeDays: boolean;
};

const monthFormatter = new Intl.DateTimeFormat('es', { month: 'long' });

/** Initials of the week, from Monday as in Ecuador. */
const WEEKDAYS = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

function pad(value: number): string {
    return String(value).padStart(2, '0');
}

/** Today as YYYY-MM-DD in local time. */
function todayKey(): string {
    return new Date().toLocaleDateString('en-CA');
}

/**
 * Days of a month in six weeks from Monday, so that every month takes the
 * same height: null for the blanks before the 1st and after the last day.
 */
function monthCells(year: number, month: number): (number | null)[] {
    const firstWeekday = (new Date(year, month, 1).getDay() + 6) % 7;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const cells: (number | null)[] = [
        ...Array.from({ length: firstWeekday }, () => null),
        ...Array.from({ length: daysInMonth }, (_, index) => index + 1),
    ];

    while (cells.length < 42) {
        cells.push(null);
    }

    return cells;
}

/** Holidays of a month, by day in order: [day number, key, holidays]. */
function monthHolidays(
    year: number,
    month: number,
    holidaysByDay: Map<string, HolidayInYear[]>,
): [number, string, HolidayInYear[]][] {
    const prefix = `${year}-${pad(month + 1)}-`;

    return [...holidaysByDay.entries()]
        .filter(([key, list]) => key.startsWith(prefix) && list.length > 0)
        .sort(([a], [b]) => a.localeCompare(b))
        .map(([key, list]) => [Number(key.slice(-2)), key, list]);
}

function holidayTone(holidays: HolidayInYear[]): 'own' | 'global' {
    return holidays.some((holiday) => !holiday.global) ? 'own' : 'global';
}

const DOT = {
    global: 'bg-destructive',
    own: 'bg-info',
};

/**
 * The twelve months of a year with the holidays marked: those of every
 * company and those of the company in different colors. Each month lists its
 * holidays under the grid. Hovering a holiday shows its name; clicking a day
 * or a holiday of the list calls onDayClick.
 */
export default function YearCalendar({
    year,
    holidaysByDay,
    onDayClick,
    canClickFreeDays,
}: YearCalendarProps) {
    const today = todayKey();
    const currentMonth = today.slice(0, 7);

    return (
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            {Array.from({ length: 12 }, (_, month) => {
                const monthName = monthFormatter.format(
                    new Date(year, month, 1),
                );
                const isCurrent = `${year}-${pad(month + 1)}` === currentMonth;
                const holidays = monthHolidays(year, month, holidaysByDay);
                const count = holidays.reduce(
                    (total, [, , list]) => total + list.length,
                    0,
                );

                return (
                    <section
                        key={month}
                        className={cn(
                            'flex flex-col overflow-hidden rounded-2xl border bg-card shadow-xs',
                            isCurrent &&
                                'border-primary/50 ring-1 ring-primary/20',
                        )}
                        aria-label={monthName}
                    >
                        <header className="flex items-baseline justify-between px-4 pt-4 pb-3">
                            <h3 className="text-base font-semibold tracking-tight capitalize">
                                {monthName}
                            </h3>
                            <span className="text-xs text-muted-foreground tabular-nums">
                                {count === 0
                                    ? 'Sin festivos'
                                    : `${count} ${count === 1 ? 'festivo' : 'festivos'}`}
                            </span>
                        </header>

                        <div className="grid grid-cols-7 gap-y-1 px-3 text-center text-[13px]">
                            {WEEKDAYS.map((weekday, index) => (
                                <div
                                    key={index}
                                    className={cn(
                                        'pb-1 text-[11px] font-medium tracking-wide text-muted-foreground uppercase',
                                        index >= 5 &&
                                            'text-muted-foreground/50',
                                    )}
                                    aria-hidden
                                >
                                    {weekday}
                                </div>
                            ))}
                            {monthCells(year, month).map((day, index) => {
                                if (day === null) {
                                    return (
                                        <div
                                            key={`blank-${index}`}
                                            className="h-8"
                                        />
                                    );
                                }

                                const key = `${year}-${pad(month + 1)}-${pad(day)}`;

                                return (
                                    <CalendarDay
                                        key={key}
                                        day={day}
                                        dayKey={key}
                                        isWeekend={index % 7 >= 5}
                                        isToday={key === today}
                                        holidays={holidaysByDay.get(key) ?? []}
                                        onClick={onDayClick}
                                        canClickFreeDays={canClickFreeDays}
                                    />
                                );
                            })}
                        </div>
                    </section>
                );
            })}
        </div>
    );
}

function CalendarDay({
    day,
    dayKey,
    isWeekend,
    isToday,
    holidays,
    onClick,
    canClickFreeDays,
}: {
    day: number;
    dayKey: string;
    isWeekend: boolean;
    isToday: boolean;
    holidays: HolidayInYear[];
    onClick: (day: string, holidays: HolidayInYear[]) => void;
    canClickFreeDays: boolean;
}) {
    const isHoliday = holidays.length > 0;
    const tone = holidayTone(holidays);
    const className = cn(
        'mx-auto flex size-8 items-center justify-center rounded-full tabular-nums transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring',
        isHoliday
            ? tone === 'own'
                ? 'bg-info font-semibold text-white shadow-sm hover:bg-info/90 hover:text-white'
                : 'bg-destructive font-semibold text-white shadow-sm hover:bg-destructive/90 hover:text-white'
            : isWeekend
              ? 'text-muted-foreground/60'
              : 'text-foreground/90',
        !isHoliday &&
            canClickFreeDays &&
            'hover:bg-muted hover:text-foreground',
        isToday &&
            (isHoliday
                ? 'ring-2 ring-primary ring-offset-2 ring-offset-card'
                : 'font-semibold text-primary ring-1 ring-primary ring-inset'),
    );

    if (!isHoliday) {
        return canClickFreeDays ? (
            <Button
                variant="ghost"
                size="icon"
                type="button"
                className={cn('p-0', className)}
                onClick={() => onClick(dayKey, [])}
                aria-label={`Registrar un día festivo el ${day}`}
            >
                {day}
            </Button>
        ) : (
            <div className={className}>{day}</div>
        );
    }

    const names = holidays.map((holiday) => holiday.name).join(' · ');

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    type="button"
                    className={cn('p-0', className)}
                    onClick={() => onClick(dayKey, holidays)}
                    aria-label={`${day}: ${names}`}
                >
                    {day}
                </Button>
            </TooltipTrigger>
            <TooltipContent>{names}</TooltipContent>
        </Tooltip>
    );
}
