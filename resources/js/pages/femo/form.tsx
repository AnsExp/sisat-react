import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Check, ChevronLeft, ChevronRight, Info } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import {
    CheckboxField,
    ChoiceCards,
    ChoiceField,
    FormField,
    FormSection,
    RepeatableRows,
    SelectField,
    SubSection,
    SystemFieldMark,
    TextareaField,
    yesNoOptions,
} from '@/components/femo/femo-fields';
import type { Option } from '@/components/femo/femo-fields';
import FemoPhysicalExam from '@/components/femo/femo-physical-exam';
import FemoRiskFactors from '@/components/femo/femo-risk-factors';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { ageFrom } from '@/lib/age';
import { cn } from '@/lib/utils';
import femo, { index as femoIndex } from '@/routes/femo';
import type { Company, Employee } from '@/types';

type FormProps = {
    employee: Employee;
    currentCompany: Company;
};

type EvaluationType = 'income' | 'newspaper' | 'refound' | 'withdrawal';

const steps = [
    {
        title: 'Datos y motivo',
        hasSystemFields: true,
        description:
            'A. Datos del establecimiento y del usuario · B. Motivo de consulta',
    },
    {
        title: 'Antecedentes',
        description: 'C. Antecedentes personales',
    },
    {
        title: 'Examen físico',
        description:
            'D. Enfermedad actual · E. Constantes vitales · F. Examen físico regional',
    },
    {
        title: 'Factores de riesgo',
        hasSystemFields: true,
        description: 'G. Factores de riesgo del trabajo actual',
    },
    {
        title: 'Historia laboral',
        description:
            'H. Actividad laboral, incidentes, accidentes y enfermedades · I. Actividades extralaborales',
    },
    {
        title: 'Exámenes y diagnóstico',
        description: 'J. Resultados de exámenes · K. Diagnóstico',
    },
    {
        title: 'Aptitud y cierre',
        description:
            'L. Aptitud médica · M. Recomendaciones · N. Retiro · O. Datos del profesional',
    },
];

const evaluationTypeOptions: (Option & {
    value: EvaluationType;
    description: string;
})[] = [
    {
        value: 'income',
        label: 'Ingreso',
        description: 'Antes de iniciar sus labores.',
    },
    {
        value: 'newspaper',
        label: 'Periódico',
        description: 'Control durante la relación laboral.',
    },
    {
        value: 'refound',
        label: 'Reintegro',
        description: 'Al volver tras una ausencia prolongada.',
    },
    {
        value: 'withdrawal',
        label: 'Retiro',
        description: 'Al terminar la relación laboral.',
    },
];

const aptitudeOptions = [
    { value: 'fit', label: 'Apto' },
    { value: 'fit_under_observation', label: 'Apto en observación' },
    { value: 'fit_with_restrictions', label: 'Apto con limitaciones' },
    { value: 'unfit', label: 'No apto' },
];

/** Priority care groups. The female only ones are hidden for men. */
const priorityCareOptions: (Option & { isFemaleOnly?: boolean })[] = [
    { value: 'pregnant', label: 'Embarazada', isFemaleOnly: true },
    { value: 'disability', label: 'Persona con discapacidad' },
    { value: 'catastrophic_illness', label: 'Enfermedad catastrófica' },
    { value: 'breastfeeding', label: 'Lactancia', isFemaleOnly: true },
    { value: 'older_adult', label: 'Adulto mayor' },
];

const bloodTypeOptions: Option[] = [
    'O+',
    'O-',
    'A+',
    'A-',
    'B+',
    'B-',
    'AB+',
    'AB-',
].map((type) => ({ value: type, label: type }));

const lateralityOptions: Option[] = [
    { value: 'right', label: 'Diestro' },
    { value: 'left', label: 'Zurdo' },
    { value: 'both', label: 'Ambidiestro' },
];

const familyPlanningOptions: Option[] = [
    { value: 'yes', label: 'Sí' },
    { value: 'no', label: 'No' },
    { value: 'no_answer', label: 'No responde' },
];

const jobPeriodOptions: Option[] = [
    { value: 'previous', label: 'Anterior' },
    { value: 'current', label: 'Actual' },
];

/**
 * Example data for the fields the company and employee models do not have
 * yet, so the form can be reviewed as a whole.
 */
const demo = {
    institution: 'Sistema Nacional de Salud',
    establishment: 'Matriz',
    clinicalHistory: 'HC-000124',
    fileNumber: 'ARCH-0087',
    admissionDate: '2023-03-01',
    professional: 'Dra. María Fernanda López',
    professionalCode: 'MSP-1234567',
};

export default function Form({ currentCompany: company, employee }: FormProps) {
    const backToList = femoIndex({ query: { company: company.slug } });

    setLayoutProps({
        breadcrumbs: [
            { title: 'FEMO', href: backToList },
            { title: employee.full_name, href: femo.form(employee) },
        ],
    });

    return (
        <>
            <Head title={`FEMO · ${employee.full_name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <header className="space-y-0.5">
                    <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        FEMO · {company.name}
                    </p>
                    <h2 className="text-xl font-semibold tracking-tight">
                        Formulario de evaluación médica ocupacional
                    </h2>
                </header>
                <PatientSummary employee={employee} />
                <FemoForm
                    employee={employee}
                    company={company}
                    cancelHref={backToList.url}
                />
            </div>
        </>
    );
}

/** Patient data, always visible so the evaluation is not entered for someone else. */
function PatientSummary({ employee }: { employee: Employee }) {
    const age = ageFrom(employee.birthday);

    return (
        <dl className="sticky top-0 z-10 grid grid-cols-2 gap-x-6 gap-y-3 rounded-lg border bg-muted/80 p-4 text-sm backdrop-blur sm:grid-cols-4 lg:grid-cols-6">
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
                <dt className="text-xs text-muted-foreground">Sexo</dt>
                <dd className="font-medium">{employee.gender_label ?? '—'}</dd>
            </div>
            <div>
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
    employee,
    cancelHref,
}: {
    employee: Employee;
    company: Company;
    cancelHref: string;
}) {
    const [currentStep, setCurrentStep] = useState(0);
    const [evaluationType, setEvaluationType] = useState<EvaluationType>();
    const formRef = useRef<HTMLFormElement>(null);
    const stepRefs = useRef<(HTMLElement | null)[]>([]);
    const isLastStep = currentStep === steps.length - 1;

    const goToStep = (step: number) => {
        setCurrentStep(step);
        formRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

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
            goToStep(currentStep + 1);
        }
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!isLastStep) {
            goToNextStep();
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
            ref={formRef}
            onSubmit={handleSubmit}
            noValidate
            className="grid scroll-mt-28 gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]"
        >
            <Stepper currentStep={currentStep} onStepClick={goToStep} />

            <div className="grid min-w-0 content-start gap-4">
                <div>
                    <p className="text-xs font-medium text-muted-foreground">
                        Paso {currentStep + 1} de {steps.length}
                    </p>
                    <h3 className="text-lg font-semibold">
                        {steps[currentStep].title}
                    </h3>
                    <p className="text-sm text-muted-foreground">
                        {steps[currentStep].description}
                    </p>
                    {steps[currentStep].hasSystemFields && (
                        <p className="mt-2 flex items-center gap-1.5 text-xs text-muted-foreground">
                            <SystemFieldMark />
                            Los campos con esta marca se completan con los datos
                            del sistema y no hace falta ingresarlos.
                        </p>
                    )}
                </div>

                {stepSection(
                    0,
                    <EstablishmentStep
                        company={company}
                        employee={employee}
                        evaluationType={evaluationType}
                        onEvaluationTypeChange={setEvaluationType}
                    />,
                )}
                {stepSection(1, <BackgroundStep employee={employee} />)}
                {stepSection(2, <PhysicalExamStep employee={employee} />)}
                {stepSection(3, <RiskFactorsStep employee={employee} />)}
                {stepSection(4, <WorkHistoryStep company={company} />)}
                {stepSection(5, <ExamsAndDiagnosisStep />)}
                {stepSection(
                    6,
                    <ClosingStep evaluationType={evaluationType} />,
                )}

                <div className="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-between">
                    <Button variant="ghost" asChild>
                        <Link href={cancelHref}>Cancelar</Link>
                    </Button>
                    <div className="flex flex-col-reverse gap-2 sm:flex-row">
                        {currentStep > 0 && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => goToStep(currentStep - 1)}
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
                </div>
            </div>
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
        <nav
            aria-label="Pasos del formulario"
            className="lg:sticky lg:top-28 lg:self-start"
        >
            <ol className="flex gap-1 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible">
                {steps.map((step, index) => {
                    const isDone = index < currentStep;
                    const isCurrent = index === currentStep;

                    return (
                        <li key={step.title} className="shrink-0">
                            <button
                                type="button"
                                disabled={!isDone}
                                onClick={() => onStepClick(index)}
                                aria-current={isCurrent ? 'step' : undefined}
                                className={cn(
                                    'flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm',
                                    isDone && 'hover:bg-accent',
                                    isCurrent && 'bg-accent font-medium',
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
                                        'whitespace-nowrap',
                                        !isCurrent && 'hidden lg:inline',
                                    )}
                                >
                                    {step.title}
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}

function EstablishmentStep({
    company,
    employee,
    evaluationType,
    onEvaluationTypeChange,
}: {
    company: Company;
    employee: Employee;
    evaluationType?: EvaluationType;
    onEvaluationTypeChange: (type: EvaluationType) => void;
}) {
    const age = ageFrom(employee.birthday);
    const today = new Date().toISOString().slice(0, 10);

    return (
        <>
            <FormSection
                letter="A"
                title="Datos del establecimiento - datos del usuario"
            >
                <SubSection title="Establecimiento">
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <FormField
                            label="Institución del sistema"
                            name="institution"
                            defaultValue={demo.institution}
                        />
                        <FormField
                            label="RUC"
                            defaultValue={company.ruc}
                            fromSystem
                        />
                        <FormField
                            label="CIIU"
                            defaultValue={company.ciiu?.code ?? 'A0111.11'}
                            fromSystem
                        />
                        <FormField
                            label="Establecimiento / centro de trabajo"
                            name="establishment"
                            defaultValue={demo.establishment}
                        />
                        <FormField
                            label="Número de historia clínica"
                            name="clinical_history_number"
                            defaultValue={demo.clinicalHistory}
                        />
                        <FormField
                            label="Número de archivo"
                            name="file_number"
                            defaultValue={demo.fileNumber}
                        />
                    </div>
                </SubSection>

                <SubSection title="Usuario">
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <FormField
                            label="Primer apellido"
                            defaultValue={employee.last_name}
                            fromSystem
                        />
                        <FormField
                            label="Segundo apellido"
                            defaultValue={employee.second_last_name ?? ''}
                            fromSystem
                        />
                        <FormField
                            label="Primer nombre"
                            defaultValue={employee.first_name}
                            fromSystem
                        />
                        <FormField
                            label="Segundo nombre"
                            defaultValue={employee.second_first_name ?? ''}
                            fromSystem
                        />
                        <FormField
                            label="Sexo"
                            defaultValue={employee.gender_label ?? ''}
                            fromSystem
                        />
                        <FormField
                            label="Fecha de nacimiento"
                            type="date"
                            defaultValue={employee.birthday ?? ''}
                            fromSystem
                        />
                        <FormField
                            label="Edad"
                            defaultValue={age !== null ? `${age} años` : ''}
                            fromSystem
                        />
                        <SelectField
                            label="Grupo sanguíneo"
                            options={bloodTypeOptions}
                            defaultValue={
                                employee.vital_signs?.blood_type ?? undefined
                            }
                            fromSystem
                        />
                        <SelectField
                            label="Lateralidad"
                            options={lateralityOptions}
                            defaultValue={
                                employee.vital_signs?.laterality ?? undefined
                            }
                            fromSystem
                        />
                    </div>
                </SubSection>

                <SubSection title="Atención prioritaria">
                    <div className="flex flex-wrap gap-x-6 gap-y-2">
                        {priorityCareOptions
                            .filter(
                                (option) =>
                                    !option.isFemaleOnly ||
                                    employee.gender !== 'male',
                            )
                            .map((option) => (
                                <CheckboxField
                                    key={option.value}
                                    label={option.label}
                                    name={`priority_care[${option.value}]`}
                                />
                            ))}
                    </div>
                </SubSection>
            </FormSection>

            <FormSection letter="B" title="Motivo de consulta">
                <ChoiceCards
                    name="evaluation_type"
                    options={evaluationTypeOptions}
                    value={evaluationType}
                    onValueChange={(value) =>
                        onEvaluationTypeChange(value as EvaluationType)
                    }
                    required
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <FormField
                        label="Puesto de trabajo (CIUO)"
                        defaultValue={
                            employee.ciuo
                                ? `${employee.ciuo.code} · ${employee.ciuo.title}`
                                : ''
                        }
                        placeholder="Sin CIUO asignada"
                        fromSystem
                    />
                    <FormField
                        label="Fecha de atención"
                        name="attended_at"
                        type="date"
                        defaultValue={today}
                        required
                    />
                    <FormField
                        label="Fecha de ingreso al trabajo"
                        name="admission_date"
                        type="date"
                        defaultValue={demo.admissionDate}
                    />
                    {evaluationType === 'refound' && (
                        <FormField
                            label="Fecha de reintegro"
                            name="return_date"
                            type="date"
                            required
                        />
                    )}
                    {evaluationType === 'withdrawal' && (
                        <FormField
                            label="Fecha del último día laboral / salida"
                            name="last_work_day"
                            type="date"
                            required
                        />
                    )}
                </div>

                <TextareaField label="Observación" name="reason_observation" />
            </FormSection>
        </>
    );
}

function BackgroundStep({ employee }: { employee: Employee }) {
    const [isUnderHormonalTreatment, setIsUnderHormonalTreatment] =
        useState<string>();
    const showGynecological = employee.gender !== 'male';
    const showMaleReproductive = employee.gender !== 'female';

    return (
        <FormSection letter="C" title="Antecedentes personales">
            <div className="grid gap-4 lg:grid-cols-2">
                <TextareaField
                    label="Antecedentes clínicos y quirúrgicos"
                    name="clinical_history"
                    placeholder="Descripción"
                />
                <TextareaField
                    label="Antecedentes familiares"
                    name="family_history"
                    placeholder="Descripción"
                />
            </div>

            <SubSection title="Condición especial para atenciones de urgencia, emergencia y tratamiento médico (referido por el paciente)">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <ChoiceField
                        label="En caso de requerir transfusiones, ¿autoriza?"
                        name="authorizes_transfusions"
                        options={yesNoOptions}
                    />
                    <ChoiceField
                        label="¿Se encuentra bajo algún tratamiento hormonal?"
                        name="hormonal_treatment"
                        options={yesNoOptions}
                        value={isUnderHormonalTreatment}
                        onValueChange={setIsUnderHormonalTreatment}
                    />
                    {isUnderHormonalTreatment === 'yes' && (
                        <FormField
                            label="¿Cuál?"
                            name="hormonal_treatment_description"
                        />
                    )}
                </div>
            </SubSection>

            {showGynecological && (
                <SubSection title="Antecedentes gineco obstétricos">
                    <div className="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
                        <FormField
                            label="Fecha de la última menstruación"
                            name="last_menstruation_date"
                            type="date"
                            className="sm:col-span-3 lg:col-span-1"
                        />
                        <FormField
                            label="Gestas"
                            name="pregnancies"
                            type="number"
                            min={0}
                        />
                        <FormField
                            label="Partos"
                            name="births"
                            type="number"
                            min={0}
                        />
                        <FormField
                            label="Cesáreas"
                            name="cesareans"
                            type="number"
                            min={0}
                        />
                        <FormField
                            label="Abortos"
                            name="abortions"
                            type="number"
                            min={0}
                        />
                    </div>
                    <FamilyPlanningFields prefix="gynecological" />
                    <PerformedExams prefix="gynecological" />
                </SubSection>
            )}

            {showMaleReproductive && (
                <SubSection title="Antecedentes reproductivos masculinos">
                    <FamilyPlanningFields prefix="male_reproductive" />
                    <PerformedExams prefix="male_reproductive" />
                </SubSection>
            )}

            <SubSection title="Consumo de sustancias">
                <SubstanceUseTable />
            </SubSection>

            <div className="grid gap-4 lg:grid-cols-2">
                <SubSection title="Estilo de vida · actividad física">
                    <RepeatableRows
                        addLabel="Agregar actividad"
                        renderRow={(row) => (
                            <div className="grid gap-3 sm:grid-cols-2">
                                <FormField
                                    label="¿Cuál?"
                                    name={`physical_activities[${row}][name]`}
                                    placeholder="Caminata, fútbol..."
                                />
                                <FormField
                                    label="Tiempo"
                                    name={`physical_activities[${row}][time]`}
                                    placeholder="3 veces por semana"
                                />
                            </div>
                        )}
                    />
                </SubSection>

                <SubSection title="Condición preexistente · medicación habitual">
                    <RepeatableRows
                        addLabel="Agregar medicación"
                        renderRow={(row) => (
                            <div className="grid gap-3 sm:grid-cols-2">
                                <FormField
                                    label="¿Cuál?"
                                    name={`medications[${row}][name]`}
                                />
                                <FormField
                                    label="Cantidad"
                                    name={`medications[${row}][amount]`}
                                />
                            </div>
                        )}
                    />
                </SubSection>
            </div>

            <TextareaField label="Observación" name="background_observation" />
        </FormSection>
    );
}

function FamilyPlanningFields({ prefix }: { prefix: string }) {
    const [usesFamilyPlanning, setUsesFamilyPlanning] = useState<string>();

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <ChoiceField
                label="Método de planificación familiar"
                name={`${prefix}[family_planning]`}
                options={familyPlanningOptions}
                value={usesFamilyPlanning}
                onValueChange={setUsesFamilyPlanning}
            />
            {usesFamilyPlanning === 'yes' && (
                <FormField
                    label="¿Cuál?"
                    name={`${prefix}[family_planning_method]`}
                />
            )}
        </div>
    );
}

function PerformedExams({ prefix }: { prefix: string }) {
    return (
        <div className="grid gap-2">
            <p className="flex items-start gap-1.5 text-xs text-muted-foreground">
                <Info className="mt-px size-3.5 shrink-0" />
                Registrar el resultado únicamente si interfiere con la actividad
                laboral y con previa autorización del titular.
            </p>
            <RepeatableRows
                initialCount={0}
                addLabel="Agregar examen realizado"
                renderRow={(row) => (
                    <div className="grid gap-3 sm:grid-cols-[1fr_8rem_1fr]">
                        <FormField
                            label="Examen realizado"
                            name={`${prefix}[exams][${row}][name]`}
                        />
                        <FormField
                            label="Tiempo (años)"
                            name={`${prefix}[exams][${row}][years]`}
                            type="number"
                            min={0}
                        />
                        <FormField
                            label="Resultado"
                            name={`${prefix}[exams][${row}][result]`}
                        />
                    </div>
                )}
            />
        </div>
    );
}

/** Tabaco, alcohol and another substance, as the rows of the state form. */
function SubstanceUseTable() {
    const substances = [
        { key: 'tobacco', label: 'Tabaco' },
        { key: 'alcohol', label: 'Alcohol' },
        { key: 'other', label: 'Otras' },
    ];

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full min-w-[40rem] text-sm">
                <thead className="bg-muted/50 text-xs text-muted-foreground">
                    <tr>
                        <th scope="col" className="p-2 text-left font-medium">
                            Sustancia
                        </th>
                        <th scope="col" className="p-2 text-left font-medium">
                            Tiempo de consumo (meses)
                        </th>
                        <th scope="col" className="p-2 font-medium">
                            Ex consumidor
                        </th>
                        <th scope="col" className="p-2 text-left font-medium">
                            Tiempo de abstinencia (meses)
                        </th>
                        <th scope="col" className="p-2 font-medium">
                            No consume
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {substances.map((substance) => (
                        <tr key={substance.key} className="border-t">
                            <th
                                scope="row"
                                className="p-2 text-left font-normal"
                            >
                                {substance.key === 'other' ? (
                                    <Input
                                        name="substances[other][name]"
                                        placeholder="Otras: ¿cuál?"
                                        aria-label="Otra sustancia"
                                        className="h-8"
                                    />
                                ) : (
                                    substance.label
                                )}
                            </th>
                            <td className="p-2">
                                <Input
                                    name={`substances[${substance.key}][months]`}
                                    type="number"
                                    min={0}
                                    aria-label={`${substance.label}: tiempo de consumo`}
                                    className="h-8"
                                />
                            </td>
                            <td className="p-2 text-center">
                                <Checkbox
                                    name={`substances[${substance.key}][former]`}
                                    aria-label={`${substance.label}: ex consumidor`}
                                />
                            </td>
                            <td className="p-2">
                                <Input
                                    name={`substances[${substance.key}][abstinence_months]`}
                                    type="number"
                                    min={0}
                                    aria-label={`${substance.label}: tiempo de abstinencia`}
                                    className="h-8"
                                />
                            </td>
                            <td className="p-2 text-center">
                                <Checkbox
                                    name={`substances[${substance.key}][none]`}
                                    aria-label={`${substance.label}: no consume`}
                                />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

/**
 * Weight and height start with the last values registered for the employee,
 * so the body mass index is already calculated.
 */
function PhysicalExamStep({ employee }: { employee: Employee }) {
    const [weight, setWeight] = useState(employee.vital_signs?.weight ?? '');
    const [height, setHeight] = useState(employee.vital_signs?.height ?? '');
    const heightInMeters = Number(height) / 100;
    const bodyMassIndex =
        Number(weight) > 0 && heightInMeters > 0
            ? (Number(weight) / heightInMeters ** 2).toFixed(1)
            : '';

    return (
        <>
            <FormSection letter="D" title="Enfermedad o problema actual">
                <TextareaField
                    label="Descripción"
                    name="current_illness"
                    rows={4}
                />
            </FormSection>

            <FormSection letter="E" title="Constantes vitales y antropometría">
                <div className="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    <FormField
                        label="Temperatura (°C)"
                        name="temperature"
                        type="number"
                        step="0.1"
                    />
                    <FormField
                        label="Presión arterial (mmHg)"
                        name="blood_pressure"
                        placeholder="120/80"
                    />
                    <FormField
                        label="Frecuencia cardiaca (lat/min)"
                        name="heart_rate"
                        type="number"
                    />
                    <FormField
                        label="Frecuencia respiratoria (fr/min)"
                        name="respiratory_rate"
                        type="number"
                    />
                    <FormField
                        label="Saturación de oxígeno (O2%)"
                        name="oxygen_saturation"
                        type="number"
                        max={100}
                    />
                    <FormField
                        label="Peso (kg)"
                        name="weight"
                        type="number"
                        step="0.1"
                        value={weight}
                        onChange={(event) => setWeight(event.target.value)}
                    />
                    <FormField
                        label="Talla (cm)"
                        name="height"
                        type="number"
                        value={height}
                        onChange={(event) => setHeight(event.target.value)}
                    />
                    <FormField
                        label="Índice de masa corporal (kg/m²)"
                        value={bodyMassIndex}
                        placeholder="Se calcula"
                        readOnly
                        tabIndex={-1}
                        className="[&_input]:bg-muted"
                    />
                    <FormField
                        label="Perímetro abdominal (cm)"
                        name="abdominal_perimeter"
                        type="number"
                    />
                </div>
            </FormSection>

            <FormSection
                letter="F"
                title="Examen físico regional"
                description="Si existe evidencia de patología, márcala y descríbela en la observación indicando el numeral (por ejemplo, 2c)."
            >
                <FemoPhysicalExam />
                <TextareaField
                    label="Observación"
                    name="physical_exam_observation"
                    placeholder="2c. Pupilas: ..."
                />
            </FormSection>
        </>
    );
}

function RiskFactorsStep({ employee }: { employee: Employee }) {
    return (
        <FormSection
            letter="G"
            title="Factores de riesgo del trabajo actual"
            description="Escribe las actividades importantes de la jornada y marca a qué riesgos expone cada una."
        >
            <FormField
                label="Puesto de trabajo"
                defaultValue={employee.position?.name ?? ''}
                fromSystem
                className="sm:max-w-sm"
            />
            <FemoRiskFactors />
        </FormSection>
    );
}

function WorkHistoryStep({ company }: { company: Company }) {
    return (
        <>
            <FormSection
                letter="H"
                title="Actividad laboral / incidentes / accidentes / enfermedades ocupacionales"
                description="Antecedentes de empleos anteriores y/o trabajo actual."
            >
                <RepeatableRows
                    addLabel="Agregar trabajo"
                    renderRow={(row) => (
                        <WorkHistoryRow
                            row={row}
                            defaultCompany={
                                row === 0 ? company.name : undefined
                            }
                        />
                    )}
                />
            </FormSection>

            <FormSection letter="I" title="Actividades extralaborales">
                <RepeatableRows
                    initialCount={0}
                    addLabel="Agregar actividad"
                    renderRow={(row) => (
                        <div className="grid gap-3 sm:grid-cols-[1fr_10rem]">
                            <FormField
                                label="Tipo de actividad"
                                name={`extra_activities[${row}][type]`}
                            />
                            <FormField
                                label="Fecha"
                                name={`extra_activities[${row}][date]`}
                                type="date"
                            />
                            <TextareaField
                                label="Descripción"
                                name={`extra_activities[${row}][description]`}
                                rows={2}
                                className="sm:col-span-2"
                            />
                        </div>
                    )}
                />
            </FormSection>
        </>
    );
}

function WorkHistoryRow({
    row,
    defaultCompany,
}: {
    row: number;
    defaultCompany?: string;
}) {
    const name = (field: string) => `work_history[${row}][${field}]`;

    return (
        <div className="grid gap-3">
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto_10rem]">
                <FormField
                    label="Centro de trabajo"
                    name={name('workplace')}
                    defaultValue={defaultCompany}
                />
                <FormField
                    label="Actividades que desempeñaba"
                    name={name('activities')}
                />
                <ChoiceField
                    label="Trabajo"
                    name={name('period')}
                    options={jobPeriodOptions}
                    defaultValue={defaultCompany ? 'current' : undefined}
                />
                <FormField
                    label="Tiempo de trabajo"
                    name={name('duration')}
                    placeholder="2 años"
                />
            </div>

            <div className="grid gap-3 rounded-md border border-dashed p-3 sm:grid-cols-2 lg:grid-cols-[auto_auto_10rem_1fr]">
                <div className="grid gap-2">
                    <span className="text-sm font-medium">
                        Accidentes de trabajo y enfermedades profesionales
                    </span>
                    <div className="flex flex-wrap gap-x-4 gap-y-2">
                        <CheckboxField
                            label="Incidente"
                            name={name('incident')}
                        />
                        <CheckboxField
                            label="Accidente"
                            name={name('accident')}
                        />
                        <CheckboxField
                            label="Enfermedad profesional"
                            name={name('occupational_disease')}
                        />
                    </div>
                </div>
                <ChoiceField
                    label="Calificado por el IESS"
                    name={name('qualified_by_iess')}
                    options={yesNoOptions}
                />
                <FormField label="Fecha" name={name('date')} type="date" />
                <FormField label="Especificar" name={name('specification')} />
            </div>

            <FormField label="Observaciones" name={name('observations')} />
        </div>
    );
}

function ExamsAndDiagnosisStep() {
    return (
        <>
            <FormSection
                letter="J"
                title="Resultados de exámenes generales y específicos"
                description="De acuerdo al riesgo y puesto de trabajo (imagen, laboratorio y otros)."
            >
                <RepeatableRows
                    addLabel="Agregar examen"
                    renderRow={(row) => (
                        <div className="grid gap-3 sm:grid-cols-[1fr_10rem_1fr]">
                            <FormField
                                label="Nombre del examen"
                                name={`exams[${row}][name]`}
                                placeholder="Audiometría"
                            />
                            <FormField
                                label="Fecha"
                                name={`exams[${row}][date]`}
                                type="date"
                            />
                            <FormField
                                label="Resultados"
                                name={`exams[${row}][result]`}
                            />
                        </div>
                    )}
                />
                <TextareaField label="Observaciones" name="exams_observation" />
            </FormSection>

            <FormSection
                letter="K"
                title="Diagnóstico"
                description="PRE: presuntivo · DEF: definitivo. Hasta 6 diagnósticos."
            >
                <RepeatableRows
                    max={6}
                    addLabel="Agregar diagnóstico"
                    renderRow={(row) => (
                        <div className="grid gap-3 sm:grid-cols-[8rem_1fr_auto]">
                            <FormField
                                label="CIE-10"
                                name={`diagnoses[${row}][code]`}
                                placeholder="Z10.0"
                            />
                            <FormField
                                label="Descripción"
                                name={`diagnoses[${row}][description]`}
                                placeholder="Examen de salud ocupacional"
                            />
                            <ChoiceField
                                label="Tipo"
                                name={`diagnoses[${row}][type]`}
                                options={[
                                    { value: 'pre', label: 'PRE' },
                                    { value: 'def', label: 'DEF' },
                                ]}
                            />
                        </div>
                    )}
                />
            </FormSection>
        </>
    );
}

function ClosingStep({ evaluationType }: { evaluationType?: EvaluationType }) {
    return (
        <>
            <FormSection letter="L" title="Aptitud médica para el trabajo">
                <ChoiceCards
                    name="aptitude"
                    options={aptitudeOptions}
                    required
                />
                <TextareaField
                    label="Observaciones"
                    name="aptitude_observation"
                />
            </FormSection>

            <FormSection letter="M" title="Recomendaciones y/o tratamiento">
                <TextareaField
                    label="Descripción"
                    name="recommendations"
                    rows={4}
                />
            </FormSection>

            {evaluationType === 'withdrawal' && (
                <FormSection
                    letter="N"
                    title="Retiro (evaluación)"
                    description="Solo para evaluaciones de retiro."
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <ChoiceField
                            label="¿Se realiza la evaluación?"
                            name="withdrawal[performed]"
                            options={yesNoOptions}
                        />
                        <ChoiceField
                            label="¿La condición de salud está relacionada con el trabajo?"
                            name="withdrawal[work_related]"
                            options={yesNoOptions}
                        />
                    </div>
                    <TextareaField
                        label="Observación"
                        name="withdrawal[observation]"
                    />
                </FormSection>
            )}

            <FormSection letter="O" title="Datos del profesional">
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField
                        label="Nombres y apellidos del profesional"
                        name="professional_name"
                        defaultValue={demo.professional}
                    />
                    <FormField
                        label="Código médico"
                        name="professional_code"
                        defaultValue={demo.professionalCode}
                    />
                </div>
                <p className="flex items-start gap-1.5 text-xs text-muted-foreground">
                    <Info className="mt-px size-3.5 shrink-0" />
                    La firma y sello del profesional y la firma del trabajador
                    (sección P) se registran en el documento impreso.
                </p>
            </FormSection>
        </>
    );
}
