import { Check, ChevronLeft, ChevronRight } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ComponentProps, FormEvent, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ageFrom } from '@/lib/age';
import { cn } from '@/lib/utils';
import type { Company, Employee } from '@/types';

type FemoFormDialogProps = {
    /** Company the employee works for, shown as read-only data. */
    company: Company;
    /** Employee being evaluated; null before one is selected. */
    employee: Employee | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type Option = { value: string; label: string };

/** Placeholder fields and options until the real FEMO fields are defined. */
const steps = [
    {
        title: 'Establecimiento',
        description: 'Datos del establecimiento y de la atención.',
    },
    {
        title: 'Motivo de consulta',
        description: 'Razón por la que se realiza la evaluación.',
    },
    {
        title: 'Antecedentes',
        description: 'Antecedentes personales del paciente.',
    },
    {
        title: 'Enfermedad actual',
        description: 'Enfermedad o problema actual.',
    },
    {
        title: 'Examen físico',
        description: 'Signos vitales y examen físico regional.',
    },
];

const evaluationTypeOptions: Option[] = [
    { value: 'pre_employment', label: 'Ingreso' },
    { value: 'periodic', label: 'Periódica' },
    { value: 'return', label: 'Reintegro' },
    { value: 'exit', label: 'Retiro' },
];

const habitOptions: Option[] = [
    { value: 'never', label: 'Nunca' },
    { value: 'occasional', label: 'Ocasional' },
    { value: 'frequent', label: 'Frecuente' },
];

const examRegions: Option[] = [
    { value: 'skin', label: 'Piel y faneras' },
    { value: 'eyes', label: 'Ojos' },
    { value: 'ears', label: 'Oídos' },
    { value: 'oropharynx', label: 'Orofaringe' },
    { value: 'nose', label: 'Nariz' },
    { value: 'neck', label: 'Cuello' },
    { value: 'chest', label: 'Tórax' },
    { value: 'abdomen', label: 'Abdomen' },
    { value: 'spine', label: 'Columna' },
    { value: 'pelvis', label: 'Pelvis' },
    { value: 'limbs', label: 'Extremidades' },
    { value: 'neurologic', label: 'Neurológico' },
];

/**
 * Dialog with the FEMO form of an employee, split in steps. It only closes
 * through the cancel button, so a click outside or the Escape key cannot
 * discard a half-filled evaluation. The fields are placeholders and nothing is
 * sent to the server yet: saving only closes the dialog.
 */
export default function FemoFormDialog({
    company,
    employee,
    open,
    onOpenChange,
}: FemoFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                showCloseButton={false}
                onInteractOutside={(event) => event.preventDefault()}
                onEscapeKeyDown={(event) => event.preventDefault()}
                className="flex max-h-[90vh] flex-col gap-0 p-0 sm:max-w-3xl"
            >
                <DialogHeader className="border-b p-6 pb-4">
                    <DialogTitle>Evaluación FEMO</DialogTitle>
                    <DialogDescription>
                        Verifica los datos del paciente antes de registrar la
                        evaluación.
                    </DialogDescription>
                    {employee && <PatientSummary employee={employee} />}
                </DialogHeader>

                {/* Mounted only while open, so every opening starts on the first step. */}
                <FemoForm
                    company={company}
                    onClose={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

/** Patient data, always visible so the evaluation is not entered for someone else. */
function PatientSummary({ employee }: { employee: Employee }) {
    const age = ageFrom(employee.birthday);

    return (
        <dl className="mt-2 grid grid-cols-2 gap-x-6 gap-y-3 rounded-lg border bg-muted/50 p-4 text-sm sm:grid-cols-4">
            <div className="col-span-2">
                <dt className="text-xs text-muted-foreground">Paciente</dt>
                <dd className="text-base font-semibold">
                    {employee.full_name}
                </dd>
            </div>
            <div>
                <dt className="text-xs text-muted-foreground">Cédula</dt>
                <dd className="font-medium tabular-nums">{employee.id_card}</dd>
            </div>
            <div>
                <dt className="text-xs text-muted-foreground">Edad</dt>
                <dd className="font-medium tabular-nums">
                    {age !== null ? `${age} años` : '—'}
                </dd>
            </div>
            <div>
                <dt className="text-xs text-muted-foreground">Género</dt>
                <dd className="font-medium">{employee.gender_label ?? '—'}</dd>
            </div>
            <div className="col-span-2 sm:col-span-3">
                <dt className="text-xs text-muted-foreground">Área y cargo</dt>
                <dd className="font-medium">
                    {employee.workspace?.name ?? 'Sin área'}
                    {' · '}
                    {employee.position?.name ?? 'Sin cargo'}
                </dd>
            </div>
        </dl>
    );
}

function FemoForm({
    company,
    onClose,
}: {
    company: Company;
    onClose: () => void;
}) {
    const [currentStep, setCurrentStep] = useState(0);
    const stepRefs = useRef<(HTMLElement | null)[]>([]);
    const isLastStep = currentStep === steps.length - 1;

    /**
     * Shows the browser message of the first invalid field of the current
     * step. Hidden steps cannot show it, so each step is checked before
     * leaving it.
     */
    const isCurrentStepValid = (): boolean => {
        const fields = stepRefs.current[currentStep]?.querySelectorAll<
            HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
        >('input, select, textarea');

        return Array.from(fields ?? []).every((field) =>
            field.reportValidity(),
        );
    };

    const goToNextStep = () => {
        if (isCurrentStepValid()) {
            setCurrentStep((step) => step + 1);
        }
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!isLastStep) {
            goToNextStep();

            return;
        }

        if (isCurrentStepValid()) {
            onClose();
        }
    };

    const stepSection = (index: number, children: ReactNode) => (
        <section
            ref={(element) => {
                stepRefs.current[index] = element;
            }}
            hidden={currentStep !== index}
            aria-label={steps[index].title}
            className="grid gap-4"
        >
            {children}
        </section>
    );

    return (
        <form
            onSubmit={handleSubmit}
            noValidate
            className="flex min-h-0 flex-1 flex-col"
        >
            <Stepper
                currentStep={currentStep}
                onStepClick={(step) => setCurrentStep(step)}
            />

            <div className="min-h-0 flex-1 overflow-y-auto px-6 py-4">
                <p className="mb-4 text-sm text-muted-foreground">
                    {steps[currentStep].description}
                </p>

                {stepSection(
                    0,
                    <div className="grid gap-4 sm:grid-cols-2">
                        <TextField
                            id="femo-company"
                            label="Empresa"
                            defaultValue={company.name}
                            readOnly
                        />
                        <TextField
                            id="femo-company-ruc"
                            label="RUC"
                            defaultValue={company.ruc}
                            readOnly
                        />
                        <TextField
                            id="femo-health-facility"
                            label="Establecimiento de salud"
                            name="health_facility"
                            required
                        />
                        <TextField
                            id="femo-medical-record"
                            label="Número de historia clínica"
                            name="medical_record_number"
                        />
                        <TextField
                            id="femo-file-number"
                            label="Número de archivo"
                            name="file_number"
                        />
                        <TextField
                            id="femo-attended-at"
                            label="Fecha de atención"
                            name="attended_at"
                            type="date"
                            required
                        />
                        <SelectField
                            id="femo-evaluation-type"
                            label="Tipo de evaluación"
                            name="evaluation_type"
                            options={evaluationTypeOptions}
                            required
                        />
                    </div>,
                )}

                {stepSection(
                    1,
                    <>
                        <TextareaField
                            id="femo-consultation-reason"
                            label="Motivo de consulta"
                            name="consultation_reason"
                            required
                        />
                        <TextareaField
                            id="femo-consultation-notes"
                            label="Observaciones"
                            name="consultation_notes"
                        />
                    </>,
                )}

                {stepSection(
                    2,
                    <>
                        <TextareaField
                            id="femo-clinical-history"
                            label="Antecedentes clínicos"
                            name="clinical_history"
                        />
                        <TextareaField
                            id="femo-surgical-history"
                            label="Antecedentes quirúrgicos"
                            name="surgical_history"
                        />
                        <div className="grid gap-4 sm:grid-cols-2">
                            <TextField
                                id="femo-allergies"
                                label="Alergias"
                                name="allergies"
                            />
                            <TextField
                                id="femo-medication"
                                label="Medicación habitual"
                                name="medication"
                            />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <SelectField
                                id="femo-tobacco"
                                label="Consumo de tabaco"
                                name="tobacco"
                                options={habitOptions}
                            />
                            <SelectField
                                id="femo-alcohol"
                                label="Consumo de alcohol"
                                name="alcohol"
                                options={habitOptions}
                            />
                            <SelectField
                                id="femo-drugs"
                                label="Otras sustancias"
                                name="drugs"
                                options={habitOptions}
                            />
                        </div>
                    </>,
                )}

                {stepSection(
                    3,
                    <>
                        <TextareaField
                            id="femo-current-illness"
                            label="Descripción de la enfermedad o problema actual"
                            name="current_illness"
                            rows={6}
                        />
                        <TextField
                            id="femo-illness-duration"
                            label="Tiempo de evolución"
                            name="illness_duration"
                            placeholder="Ej. 2 semanas"
                        />
                    </>,
                )}

                {stepSection(
                    4,
                    <>
                        <div className="grid gap-4 sm:grid-cols-4">
                            <TextField
                                id="femo-blood-pressure"
                                label="Presión arterial"
                                name="blood_pressure"
                                placeholder="120/80"
                            />
                            <TextField
                                id="femo-heart-rate"
                                label="Frec. cardíaca"
                                name="heart_rate"
                                type="number"
                                min={0}
                            />
                            <TextField
                                id="femo-respiratory-rate"
                                label="Frec. respiratoria"
                                name="respiratory_rate"
                                type="number"
                                min={0}
                            />
                            <TextField
                                id="femo-temperature"
                                label="Temperatura (°C)"
                                name="temperature"
                                type="number"
                                step="0.1"
                            />
                            <TextField
                                id="femo-oxygen-saturation"
                                label="Saturación O₂ (%)"
                                name="oxygen_saturation"
                                type="number"
                                min={0}
                                max={100}
                            />
                            <TextField
                                id="femo-weight"
                                label="Peso (kg)"
                                name="weight"
                                type="number"
                                min={0}
                                step="0.1"
                            />
                            <TextField
                                id="femo-height"
                                label="Talla (cm)"
                                name="height"
                                type="number"
                                min={0}
                                step="0.1"
                            />
                        </div>

                        <fieldset className="grid gap-3">
                            <legend className="mb-2 text-sm font-medium">
                                Regiones con hallazgos
                            </legend>
                            <div className="grid gap-3 sm:grid-cols-3">
                                {examRegions.map((region) => (
                                    <label
                                        key={region.value}
                                        className="flex items-center gap-2 text-sm"
                                    >
                                        <Checkbox
                                            name="regions_with_findings[]"
                                            value={region.value}
                                        />
                                        {region.label}
                                    </label>
                                ))}
                            </div>
                        </fieldset>

                        <TextareaField
                            id="femo-regional-findings"
                            label="Descripción de los hallazgos"
                            name="regional_findings"
                        />
                    </>,
                )}
            </div>

            <DialogFooter className="border-t px-6 py-4 sm:justify-between">
                <Button type="button" variant="outline" onClick={onClose}>
                    Cancelar
                </Button>
                <div className="flex flex-col-reverse gap-2 sm:flex-row">
                    {currentStep > 0 && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setCurrentStep((step) => step - 1)}
                        >
                            <ChevronLeft />
                            Anterior
                        </Button>
                    )}
                    {isLastStep ? (
                        <Button type="submit">
                            <Check />
                            Guardar evaluación
                        </Button>
                    ) : (
                        <Button type="button" onClick={goToNextStep}>
                            Siguiente
                            <ChevronRight />
                        </Button>
                    )}
                </div>
            </DialogFooter>
        </form>
    );
}

/** Steps of the form. Only the steps already passed can be reopened. */
function Stepper({
    currentStep,
    onStepClick,
}: {
    currentStep: number;
    onStepClick: (step: number) => void;
}) {
    return (
        <ol className="flex gap-2 border-b px-6 py-3">
            {steps.map((step, index) => {
                const isDone = index < currentStep;
                const isCurrent = index === currentStep;

                return (
                    <li key={step.title} className="flex flex-1 items-center">
                        <button
                            type="button"
                            disabled={!isDone}
                            onClick={() => onStepClick(index)}
                            aria-current={isCurrent ? 'step' : undefined}
                            className={cn(
                                'flex items-center gap-2 rounded-md text-left text-sm',
                                isDone && 'hover:text-foreground',
                                !isCurrent && 'text-muted-foreground',
                            )}
                        >
                            <span
                                className={cn(
                                    'flex size-6 shrink-0 items-center justify-center rounded-full border text-xs font-medium',
                                    isCurrent &&
                                        'border-primary bg-primary text-primary-foreground',
                                    isDone && 'border-primary text-primary',
                                )}
                            >
                                {isDone ? (
                                    <Check className="size-3.5" />
                                ) : (
                                    index + 1
                                )}
                            </span>
                            <span
                                className={cn(
                                    'hidden sm:inline',
                                    isCurrent && 'font-medium',
                                )}
                            >
                                {step.title}
                            </span>
                        </button>
                    </li>
                );
            })}
        </ol>
    );
}

function TextField({
    id,
    label,
    ...inputProps
}: { id: string; label: string } & ComponentProps<typeof Input>) {
    return (
        <Field>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>
            <Input id={id} {...inputProps} />
        </Field>
    );
}

function TextareaField({
    id,
    label,
    rows = 3,
    ...textareaProps
}: { id: string; label: string } & ComponentProps<typeof Textarea>) {
    return (
        <Field>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>
            <Textarea id={id} rows={rows} {...textareaProps} />
        </Field>
    );
}

function SelectField({
    id,
    label,
    name,
    options,
    required,
}: {
    id: string;
    label: string;
    name: string;
    options: Option[];
    required?: boolean;
}) {
    return (
        <Field>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>
            <Select name={name} required={required}>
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
