import { DatabaseZap, Plus, Trash2 } from 'lucide-react';
import { useId, useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import DatePicker from '@/components/date-picker';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

export type Option = { value: string; label: string };

export const yesNoOptions: Option[] = [
    { value: 'yes', label: 'Sí' },
    { value: 'no', label: 'No' },
];

/**
 * A lettered section of the state form (A. Datos del establecimiento, B. ...),
 * so the user can match the screen with the paper form.
 */
export function FormSection({
    letter,
    title,
    description,
    children,
}: {
    letter: string;
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="grid gap-4 rounded-xl border bg-card p-4 sm:p-6">
            <header className="flex items-start gap-3">
                <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-primary/10 text-sm font-semibold text-primary">
                    {letter}
                </span>
                <div className="space-y-0.5">
                    <h3 className="leading-7 font-semibold">{title}</h3>
                    {description && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
            </header>
            {children}
        </section>
    );
}

/**
 * A titled group of fields inside a section. With `fromSystem` the whole
 * group comes from the database.
 */
export function SubSection({
    title,
    children,
    className,
    fromSystem = false,
}: {
    title: string;
    children: ReactNode;
    className?: string;
    fromSystem?: boolean;
}) {
    return (
        <div className={cn('grid gap-3', className)}>
            <h4 className="flex items-center gap-1.5 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {title}
                {fromSystem && <SystemFieldMark />}
            </h4>
            {children}
        </div>
    );
}

/**
 * Mark for the fields filled from the database, which the user does not
 * have to type.
 */
export function SystemFieldMark() {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span
                    tabIndex={0}
                    className="inline-flex text-primary outline-none focus-visible:ring-2 focus-visible:ring-ring/50"
                >
                    <DatabaseZap className="size-3.5" aria-hidden />
                    <span className="sr-only">(dato del sistema)</span>
                </span>
            </TooltipTrigger>
            <TooltipContent>
                Se completa con los datos del sistema
            </TooltipContent>
        </Tooltip>
    );
}

export function FormField({
    id,
    label,
    className,
    fromSystem = false,
    disabled,
    name,
    ...inputProps
}: {
    label: string;
    /**
     * The value comes from the database: it is marked, cannot be edited and
     * has no name, so it is not sent with the form.
     */
    fromSystem?: boolean;
} & ComponentProps<typeof Input>) {
    const generatedId = useId();
    const fieldId = id ?? generatedId;

    return (
        <Field className={className}>
            <FieldLabel htmlFor={fieldId}>
                {label}
                {fromSystem && <SystemFieldMark />}
            </FieldLabel>
            {inputProps.type === 'date' ? (
                <DatePicker
                    id={fieldId}
                    name={fromSystem ? undefined : name}
                    disabled={disabled || fromSystem}
                    required={inputProps.required}
                    defaultValue={inputProps.defaultValue as string | undefined}
                />
            ) : (
                <Input
                    id={fieldId}
                    name={fromSystem ? undefined : name}
                    disabled={disabled || fromSystem}
                    {...inputProps}
                />
            )}
        </Field>
    );
}

export function TextareaField({
    id,
    label,
    rows = 3,
    className,
    ...textareaProps
}: { label: string } & ComponentProps<typeof Textarea>) {
    const generatedId = useId();
    const fieldId = id ?? generatedId;

    return (
        <Field className={className}>
            <FieldLabel htmlFor={fieldId}>{label}</FieldLabel>
            <Textarea id={fieldId} rows={rows} {...textareaProps} />
        </Field>
    );
}

export function SelectField({
    label,
    name,
    options,
    defaultValue,
    required,
    fromSystem = false,
    className,
}: {
    label: string;
    name?: string;
    options: Option[];
    defaultValue?: string;
    required?: boolean;
    /**
     * The value comes from the database: it is marked, cannot be edited and
     * has no name, so it is not sent with the form.
     */
    fromSystem?: boolean;
    className?: string;
}) {
    const id = useId();

    return (
        <Field className={className}>
            <FieldLabel htmlFor={id}>
                {label}
                {fromSystem && <SystemFieldMark />}
            </FieldLabel>
            <Select
                name={fromSystem ? undefined : name}
                defaultValue={defaultValue}
                required={required}
                disabled={fromSystem}
            >
                <SelectTrigger id={id} className="w-full">
                    <SelectValue placeholder="Selecciona" />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
    );
}

/** Inline radio options, for the short "SI / NO" choices of the form. */
export function ChoiceField({
    label,
    name,
    options,
    value,
    defaultValue,
    onValueChange,
    required,
    className,
}: {
    label: string;
    name: string;
    options: Option[];
    value?: string;
    defaultValue?: string;
    onValueChange?: (value: string) => void;
    required?: boolean;
    className?: string;
}) {
    const id = useId();

    return (
        <Field className={className}>
            <FieldLabel id={id}>{label}</FieldLabel>
            <RadioGroup
                name={name}
                value={value}
                defaultValue={defaultValue}
                onValueChange={onValueChange}
                required={required}
                aria-labelledby={id}
                className="flex flex-wrap gap-x-5 gap-y-2"
            >
                {options.map((option) => (
                    <Label key={option.value} className="font-normal">
                        <RadioGroupItem value={option.value} />
                        {option.label}
                    </Label>
                ))}
            </RadioGroup>
        </Field>
    );
}

/** Large radio cards, for choices that decide the rest of the form. */
export function ChoiceCards({
    name,
    options,
    value,
    onValueChange,
    required,
    className,
}: {
    name: string;
    options: (Option & { description?: string })[];
    value?: string;
    onValueChange?: (value: string) => void;
    required?: boolean;
    className?: string;
}) {
    return (
        <RadioGroup
            name={name}
            value={value}
            onValueChange={onValueChange}
            required={required}
            className={cn(
                'grid gap-3 sm:grid-cols-2 lg:grid-cols-4',
                className,
            )}
        >
            {options.map((option) => (
                <Label
                    key={option.value}
                    className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 leading-normal font-normal transition-colors hover:bg-accent/50 has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                >
                    <RadioGroupItem value={option.value} className="mt-0.5" />
                    <span className="grid gap-0.5">
                        <span className="font-medium">{option.label}</span>
                        {option.description && (
                            <span className="text-xs text-muted-foreground">
                                {option.description}
                            </span>
                        )}
                    </span>
                </Label>
            ))}
        </RadioGroup>
    );
}

/**
 * A checkbox with its label. Without a name it is not sent: use it so, and
 * disabled, for values that come from the database.
 */
export function CheckboxField({
    label,
    name,
    defaultChecked,
    disabled,
}: {
    label: string;
    name?: string;
    defaultChecked?: boolean;
    disabled?: boolean;
}) {
    return (
        <Label className={cn('font-normal', disabled && 'cursor-not-allowed')}>
            <Checkbox
                name={name}
                defaultChecked={defaultChecked}
                disabled={disabled}
            />
            {label}
        </Label>
    );
}

/**
 * Rows the user can add and remove, for the tables of the form that have a
 * variable length (previous jobs, exams, diagnoses...).
 */
export function RepeatableRows({
    initialCount = 1,
    max,
    addLabel,
    renderRow,
}: {
    initialCount?: number;
    max?: number;
    addLabel: string;
    renderRow: (index: number) => ReactNode;
}) {
    const [rowKeys, setRowKeys] = useState(() =>
        Array.from({ length: initialCount }, (_, index) => index),
    );
    const canAdd = max === undefined || rowKeys.length < max;

    const addRow = () =>
        setRowKeys((keys) => [...keys, Math.max(-1, ...keys) + 1]);

    const removeRow = (key: number) =>
        setRowKeys((keys) => keys.filter((rowKey) => rowKey !== key));

    return (
        <div className="grid gap-3">
            {rowKeys.map((key, index) => (
                <div
                    key={key}
                    className="flex items-start gap-2 rounded-lg border bg-muted/30 p-3"
                >
                    <span className="mt-1.5 w-5 shrink-0 text-xs font-medium text-muted-foreground tabular-nums">
                        {index + 1}
                    </span>
                    <div className="min-w-0 flex-1">{renderRow(key)}</div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="shrink-0 text-muted-foreground"
                        onClick={() => removeRow(key)}
                        aria-label={`Quitar fila ${index + 1}`}
                    >
                        <Trash2 />
                    </Button>
                </div>
            ))}

            {canAdd && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="justify-self-start"
                    onClick={addRow}
                >
                    <Plus />
                    {addLabel}
                </Button>
            )}
        </div>
    );
}
