import { CalendarIcon } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { ComponentProps } from 'react';
import { es } from 'react-day-picker/locale';
import { Calendar } from '@/components/ui/calendar';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupInput,
} from '@/components/ui/input-group';
import {
    Popover,
    PopoverAnchor,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { isoDate } from '@/components/vulnerability-groups/date-range';

type DatePickerProps = Omit<
    ComponentProps<'input'>,
    'type' | 'value' | 'defaultValue' | 'onChange' | 'min' | 'max'
> & {
    /** Dates go in and out as Y-m-d, like in a native date input. */
    value?: string | null;
    defaultValue?: string | null;
    min?: string | null;
    max?: string | null;
    /** Called with a complete date, or with '' when the field is emptied. */
    onChange?: (date: string) => void;
};

const FIRST_YEAR = 1900;
const LAST_YEAR = 2100;

function toDate(iso: string): Date {
    return new Date(`${iso}T00:00:00`);
}

/** Y-m-d as the user reads it, dd/mm/yyyy. */
function toText(iso: string | null | undefined): string {
    return iso ? iso.slice(0, 10).split('-').reverse().join('/') : '';
}

/** Y-m-d of a complete and real date, or '' for anything else. */
function toIso(text: string): string {
    const match = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(text.trim());

    if (!match) {
        return '';
    }

    const [day, month, year] = match.slice(1).map(Number);
    const date = new Date(year, month - 1, day);

    // 31/02 would silently become a day of March.
    return year >= FIRST_YEAR &&
        year <= LAST_YEAR &&
        date.getMonth() === month - 1 &&
        date.getDate() === day
        ? isoDate(date)
        : '';
}

/** Adds the slashes while the user types; also takes a pasted Y-m-d. */
function mask(raw: string, previous: string): string {
    if (/^\d{4}-\d{2}-\d{2}$/.test(raw.trim())) {
        return toText(raw.trim());
    }

    const text = raw
        .replace(/[-.\s]/g, '/')
        .replace(/[^\d/]/g, '')
        .replace(/^(\d{2})(\d)/, '$1/$2')
        .replace(/^(\d{1,2}\/\d{2})(\d)/, '$1/$2')
        .slice(0, 10);

    return text.length > previous.length &&
        /^(\d{2}|\d{1,2}\/\d{2})$/.test(text)
        ? `${text}/`
        : text;
}

/**
 * Date field: it can be typed (dd/mm/yyyy) or picked from the calendar. The
 * form receives it as Y-m-d under `name`.
 */
export default function DatePicker({
    id,
    name,
    value,
    defaultValue,
    min,
    max,
    onChange,
    onBlur,
    className,
    disabled,
    ...props
}: DatePickerProps) {
    const generatedId = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const [open, setOpen] = useState(false);
    const [text, setText] = useState(() => toText(value ?? defaultValue));
    const [lastValue, setLastValue] = useState(value);
    const iso = toIso(text);

    // Controlled: follow the value when it changes from the outside.
    if (value !== lastValue) {
        setLastValue(value);

        if ((value ?? '') !== iso) {
            setText(toText(value));
        }
    }

    const problem =
        text === ''
            ? ''
            : iso === ''
              ? 'Escribe una fecha válida: día/mes/año.'
              : min && iso < min
                ? `La fecha no puede ser anterior al ${toText(min)}.`
                : max && iso > max
                  ? `La fecha no puede ser posterior al ${toText(max)}.`
                  : '';

    // The browser stops the form and shows the message, as in any field.
    useEffect(() => {
        inputRef.current?.setCustomValidity(problem);
    }, [problem]);

    const change = (next: string) => {
        setText(next);

        const nextIso = toIso(next);

        if (nextIso !== iso && (nextIso !== '' || next === '')) {
            onChange?.(nextIso);
        } else if (next === '' && text !== '') {
            onChange?.('');
        }
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverAnchor asChild>
                <InputGroup className={className} data-disabled={disabled}>
                    <InputGroupInput
                        {...props}
                        ref={inputRef}
                        id={id ?? generatedId}
                        inputMode="numeric"
                        autoComplete="off"
                        placeholder="dd/mm/aaaa"
                        disabled={disabled}
                        value={text}
                        onChange={(event) =>
                            change(mask(event.target.value, text))
                        }
                        onBlur={(event) => {
                            // A date left half typed goes back to the one in use.
                            if (iso !== '') {
                                setText(toText(iso));
                            } else if (value) {
                                setText(toText(value));
                            }

                            onBlur?.(event);
                        }}
                    />
                    <InputGroupAddon align="inline-end">
                        <PopoverTrigger asChild>
                            <InputGroupButton
                                size="icon-xs"
                                disabled={disabled}
                                aria-label="Abrir el calendario"
                            >
                                <CalendarIcon />
                            </InputGroupButton>
                        </PopoverTrigger>
                    </InputGroupAddon>
                </InputGroup>
            </PopoverAnchor>

            {name && (
                <input
                    type="hidden"
                    name={name}
                    value={iso}
                    disabled={disabled}
                />
            )}

            <PopoverContent className="w-auto p-0" align="end">
                <Calendar
                    mode="single"
                    locale={es}
                    captionLayout="dropdown"
                    formatters={{
                        formatMonthDropdown: (month) =>
                            month.toLocaleString('es', { month: 'short' }),
                    }}
                    selected={iso ? toDate(iso) : undefined}
                    defaultMonth={
                        iso
                            ? toDate(iso)
                            : max && max < isoDate(new Date())
                              ? toDate(max)
                              : undefined
                    }
                    startMonth={
                        min
                            ? toDate(min)
                            : new Date(new Date().getFullYear() - 90, 0)
                    }
                    endMonth={
                        max
                            ? toDate(max)
                            : new Date(new Date().getFullYear() + 10, 11)
                    }
                    disabled={[
                        ...(min ? [{ before: toDate(min) }] : []),
                        ...(max ? [{ after: toDate(max) }] : []),
                    ]}
                    onSelect={(date) => {
                        if (date) {
                            change(toText(isoDate(date)));
                        }

                        setOpen(false);
                    }}
                    autoFocus
                />
            </PopoverContent>
        </Popover>
    );
}
