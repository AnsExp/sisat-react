import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/react';
import { Check, ChevronLeft, ChevronRight, Info } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import FemoController from '@/actions/App/Http/Controllers/FemoController';
import CieSearchField from '@/components/cie-search-field';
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
import SignatureDialog from '@/components/signature/signature-dialog';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { isoDate } from '@/components/vulnerability-groups/date-range';
import { ageFrom } from '@/lib/age';
import { cn } from '@/lib/utils';
import femo, { index as femoIndex } from '@/routes/femo';
import type { Auth, Company, Employee, VulnerabilityGroup } from '@/types';

type FormProps = {
    /** With the vulnerabilities in force today. */
    employee: Employee;
    currentCompany: Company;
    /** Catalog of vulnerability groups: the priority care options. */
    vulnerabilityGroups: VulnerabilityGroup[];
    /** Section O when the user is a doctor; null when it is typed. */
    professional: Professional | null;
};

type Professional = {
    professional_name: string;
    professional_code: string;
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

export default function FemoFormPage({
    currentCompany: company,
    employee,
    vulnerabilityGroups,
    professional,
}: FormProps) {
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
                    vulnerabilityGroups={vulnerabilityGroups}
                    professional={professional}
                    listHref={backToList.url}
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

/** The CSRF token Laravel leaves in the XSRF-TOKEN cookie. */
function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=')[1]) : '';
}

/** File name the server gives in Content-Disposition, if any. */
function fileNameFrom(response: Response): string | null {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition);

    return match ? decodeURIComponent(match[1]) : null;
}

function downloadBlob(blob: Blob, fileName: string) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = fileName;
    document.body.append(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
}

function FemoForm({
    company,
    employee,
    vulnerabilityGroups,
    professional,
    listHref,
}: {
    employee: Employee;
    company: Company;
    vulnerabilityGroups: VulnerabilityGroup[];
    professional: Professional | null;
    listHref: string;
}) {
    const [currentStep, setCurrentStep] = useState(0);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const [isSigning, setIsSigning] = useState(false);
    const formRef = useRef<HTMLFormElement>(null);
    const [evaluationType, setEvaluationType] = useState<EvaluationType>();
    const stepsTopRef = useRef<HTMLDivElement>(null);
    const stepRefs = useRef<(HTMLElement | null)[]>([]);
    const isLastStep = currentStep === steps.length - 1;

    const goToStep = (step: number) => {
        setCurrentStep(step);
        stepsTopRef.current?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        });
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

    /**
     * Step that holds the field of a server error, e.g. `diagnoses.0.code`
     * is the field `diagnoses[0][code]` (or a group of fields under it).
     */
    const stepOfError = (errorKey: string): number => {
        const [first, ...rest] = errorKey.split('.');
        const name = CSS.escape(
            first + rest.map((part) => `[${part}]`).join(''),
        );

        return stepRefs.current.findIndex(
            (step) =>
                step?.querySelector(`[name="${name}"], [name^="${name}["]`) !=
                null,
        );
    };

    /** Takes the user to the first step with an error. */
    const handleError = (errors: Record<string, string>) => {
        const errorSteps = Object.keys(errors)
            .map(stepOfError)
            .filter((step) => step >= 0);

        if (errorSteps.length > 0) {
            goToStep(Math.min(...errorSteps));
        }
    };

    /**
     * Enter in a field before the last step only moves on. On the last step,
     * once its own fields are valid (the previous steps were checked when
     * leaving them), the worker is asked to sign.
     */
    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!isLastStep) {
            goToNextStep();

            return;
        }

        if (!processing && isCurrentStepValid()) {
            setIsSigning(true);
        }
    };

    /**
     * Sends the evaluation with the worker signature, which is only stamped
     * on the PDF. The answer is the zip of the documents, so it is sent with
     * fetch (an Inertia visit cannot download a file): the zip is saved and
     * the user goes back to the FEMO list.
     */
    const send = async (workerSignature: string) => {
        const body = new FormData(formRef.current!);
        body.append('worker_signature', workerSignature);

        setProcessing(true);

        try {
            const response = await fetch(
                FemoController.store.url(employee.key),
                {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-XSRF-TOKEN': xsrfToken(),
                    },
                },
            );

            if (response.status === 422) {
                const body: { errors: Record<string, string[]> } =
                    await response.json();
                const firstMessages = Object.fromEntries(
                    Object.entries(body.errors).map(([key, messages]) => [
                        key,
                        messages[0],
                    ]),
                );

                setErrors(firstMessages);
                setIsSigning(false);
                handleError(firstMessages);

                return;
            }

            if (!response.ok) {
                setErrors({
                    form: 'No se pudieron generar los documentos de la evaluación. Inténtalo de nuevo.',
                });
                setIsSigning(false);
                stepsTopRef.current?.scrollIntoView({ block: 'start' });

                return;
            }

            downloadBlob(
                await response.blob(),
                fileNameFrom(response) ?? `femo-${employee.id_card}.zip`,
            );
            router.visit(listHref);
        } catch {
            setErrors({
                form: 'No hay conexión con el servidor. Revisa tu red e inténtalo de nuevo.',
            });
            setIsSigning(false);
        } finally {
            setProcessing(false);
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
            className="grid gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]"
        >
            <Stepper currentStep={currentStep} onStepClick={goToStep} />

            <div
                ref={stepsTopRef}
                className="grid min-w-0 scroll-mt-28 content-start gap-4"
            >
                {Object.keys(errors).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-lg border border-destructive/50 bg-destructive/5 p-4 text-sm"
                    >
                        <p className="font-medium text-destructive">
                            No se generó el PDF de la evaluación. Revisa estos
                            datos:
                        </p>
                        <ul className="mt-2 list-disc ps-5 text-destructive">
                            {Object.entries(errors).map(([key, message]) => (
                                <li key={key}>{message}</li>
                            ))}
                        </ul>
                    </div>
                )}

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
                        vulnerabilityGroups={vulnerabilityGroups}
                        evaluationType={evaluationType}
                        onEvaluationTypeChange={setEvaluationType}
                    />,
                )}
                {stepSection(1, <BackgroundStep employee={employee} />)}
                {stepSection(2, <PhysicalExamStep />)}
                {stepSection(3, <RiskFactorsStep employee={employee} />)}
                {stepSection(4, <WorkHistoryStep company={company} />)}
                {stepSection(5, <ExamsAndDiagnosisStep />)}
                {stepSection(
                    6,
                    <ClosingStep
                        evaluationType={evaluationType}
                        professional={professional}
                    />,
                )}

                <div className="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-between">
                    <Button variant="ghost" asChild>
                        <Link href={listHref}>Cancelar</Link>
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
                            <Button type="submit" disabled={processing}>
                                {processing ? <Spinner /> : <Check />}
                                Firmar y generar documentos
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

            <SignatureDialog
                open={isSigning}
                onOpenChange={setIsSigning}
                title="Firma del trabajador"
                description="El trabajador firma en el recuadro para dejar constancia de la evaluación. La firma se estampa en la evaluación y en el certificado, y no se guarda en el sistema."
                signer={
                    <>
                        <p className="font-medium">{employee.full_name}</p>
                        <p className="text-xs text-muted-foreground">
                            C.I. {employee.id_card}
                        </p>
                    </>
                }
                confirmText="Firmar y generar documentos"
                onSign={send}
                processing={processing}
            />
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
                            <Button
                                variant="ghost"
                                type="button"
                                disabled={!isDone}
                                onClick={() => onStepClick(index)}
                                aria-current={isCurrent ? 'step' : undefined}
                                className={cn(
                                    'h-auto w-full justify-start px-2 py-1.5 font-normal disabled:opacity-100',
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
                            </Button>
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
    vulnerabilityGroups,
    evaluationType,
    onEvaluationTypeChange,
}: {
    company: Company;
    employee: Employee;
    vulnerabilityGroups: VulnerabilityGroup[];
    evaluationType?: EvaluationType;
    onEvaluationTypeChange: (type: EvaluationType) => void;
}) {
    const age = ageFrom(employee.birthday);
    /** Groups of the vulnerabilities in force today, loaded by the server. */
    const priorityCareGroupIds = new Set(
        (employee.vulnerabilities ?? []).map(
            (vulnerability) => vulnerability.vulnerability_group_id,
        ),
    );
    const today = isoDate(new Date());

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
                            defaultValue={employee.workspace?.name ?? ''}
                        />
                        <FormField
                            label="Número de historia clínica"
                            name="clinical_history_number"
                            defaultValue={employee.id_card}
                        />
                        <FormField
                            label="Número de archivo"
                            name="file_number"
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
                            name="blood_type"
                            options={bloodTypeOptions}
                        />
                        <SelectField
                            label="Lateralidad"
                            name="laterality"
                            options={lateralityOptions}
                        />
                    </div>
                </SubSection>

                <SubSection title="Atención prioritaria" fromSystem>
                    <div className="flex flex-wrap gap-x-6 gap-y-2">
                        {vulnerabilityGroups.map((group) => (
                            <CheckboxField
                                key={group.id}
                                label={group.name}
                                defaultChecked={priorityCareGroupIds.has(
                                    group.id,
                                )}
                                disabled
                            />
                        ))}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {priorityCareGroupIds.size === 0
                            ? 'El empleado no pertenece a ningún grupo vulnerable. '
                            : 'Grupos vulnerables vigentes hoy. '}
                        Se registran en la ficha del empleado.
                    </p>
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
                        defaultValue={employee.hired_at ?? ''}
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
        <div className="overflow-hidden rounded-lg border">
            <Table className="w-full min-w-[40rem] text-sm">
                <TableHeader className="bg-muted/50 text-xs text-muted-foreground">
                    <TableRow>
                        <TableHead
                            scope="col"
                            className="h-auto p-2 text-left font-medium whitespace-normal"
                        >
                            Sustancia
                        </TableHead>
                        <TableHead
                            scope="col"
                            className="h-auto p-2 text-left font-medium whitespace-normal"
                        >
                            Tiempo de consumo (meses)
                        </TableHead>
                        <TableHead
                            scope="col"
                            className="h-auto p-2 font-medium whitespace-normal"
                        >
                            Ex consumidor
                        </TableHead>
                        <TableHead
                            scope="col"
                            className="h-auto p-2 text-left font-medium whitespace-normal"
                        >
                            Tiempo de abstinencia (meses)
                        </TableHead>
                        <TableHead
                            scope="col"
                            className="h-auto p-2 font-medium whitespace-normal"
                        >
                            No consume
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {substances.map((substance) => (
                        <TableRow key={substance.key}>
                            <TableHead
                                scope="row"
                                className="h-auto p-2 text-left font-normal whitespace-normal"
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
                            </TableHead>
                            <TableCell className="p-2">
                                <Input
                                    name={`substances[${substance.key}][months]`}
                                    type="number"
                                    min={0}
                                    aria-label={`${substance.label}: tiempo de consumo`}
                                    className="h-8"
                                />
                            </TableCell>
                            <TableCell className="p-2 text-center">
                                <Checkbox
                                    name={`substances[${substance.key}][former]`}
                                    aria-label={`${substance.label}: ex consumidor`}
                                />
                            </TableCell>
                            <TableCell className="p-2">
                                <Input
                                    name={`substances[${substance.key}][abstinence_months]`}
                                    type="number"
                                    min={0}
                                    aria-label={`${substance.label}: tiempo de abstinencia`}
                                    className="h-8"
                                />
                            </TableCell>
                            <TableCell className="p-2 text-center">
                                <Checkbox
                                    name={`substances[${substance.key}][none]`}
                                    aria-label={`${substance.label}: no consume`}
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}

/**
 * The doctor measures weight and height in every evaluation: they change too
 * often to take them from the employee. The body mass index follows them.
 */
function PhysicalExamStep() {
    const [weight, setWeight] = useState('');
    const [height, setHeight] = useState('');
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
                        required
                        value={weight}
                        onChange={(event) => setWeight(event.target.value)}
                    />
                    <FormField
                        label="Talla (cm)"
                        name="height"
                        type="number"
                        required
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
                        <div className="grid gap-3 sm:grid-cols-[1fr_auto]">
                            <CieSearchField
                                label="Diagnóstico CIE-10"
                                name={`diagnoses[${row}][code]`}
                                descriptionName={`diagnoses[${row}][description]`}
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

function ClosingStep({
    evaluationType,
    professional,
}: {
    evaluationType?: EvaluationType;
    /** From the doctor of the user; without it the professional is typed. */
    professional: Professional | null;
}) {
    const { user } = usePage<{ auth: Auth }>().props.auth;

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
                        defaultValue={
                            professional?.professional_name ?? user.name
                        }
                        fromSystem={professional !== null}
                    />
                    <FormField
                        label="Código médico"
                        name="professional_code"
                        defaultValue={
                            professional?.professional_code ??
                            user.professional_code ??
                            ''
                        }
                        fromSystem={professional !== null}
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
