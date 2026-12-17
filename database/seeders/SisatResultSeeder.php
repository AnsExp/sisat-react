<?php

namespace Database\Seeders;

use App\Enums\AbsenceCause;
use App\Enums\AccidentClosureReason;
use App\Enums\AccidentInvestigationProcedureStep;
use App\Enums\AccidentInvestigationProcedureType;
use App\Enums\Concerns\StepFlow;
use App\Enums\ControlHierarchy;
use App\Enums\ControlMeasureState;
use App\Enums\ControlRiskLevel;
use App\Enums\DocumentStage;
use App\Enums\ManagementPlanningStatus;
use App\Enums\ManagementPlanningType;
use App\Enums\TrainingModality;
use App\Enums\VerificationFrequency;
use App\Enums\VerificationOutcome;
use App\Enums\WorkIncidentStatus;
use App\Enums\WorkIncidentType;
use App\Models\Absence;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ModuleChecker;
use App\Support\AccidentClosure;
use App\Support\AccidentNotice;
use App\Support\ControlSystemSchedule;
use BackedEnum;
use Database\Seeders\Concerns\WritesSimplePdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Results of the SISAT activities to present the project: for every company,
 * the activities that apply to it get records with the same shape the
 * App\Http\Services\Sisat classes save, with Ecuadorian occupational health
 * content. Each company has its own maturity, so some comply with almost
 * everything and others are just starting. Evidences are small PDFs with
 * their own text. Runs after CompanySeeder, UsersSeeder and SisatSeeder.
 */
class SisatResultSeeder extends Seeder
{
    use WritesSimplePdf;

    private Company $company;

    /** @var Collection<int, Employee> */
    private Collection $employees;

    /** @var Collection<int, int> */
    private Collection $userIds;

    /** @var Collection<string, SisatActivity> */
    private Collection $activities;

    /** Share of the work the company has done, between 0 and 1. */
    private float $maturity;

    private Carbon $today;

    /**
     * Items the user enters in the step checklists, by activity.
     *
     * @var array<string, list<string>>
     */
    private const ENTERED_ITEMS = [
        'exposure-groups-identification' => [
            'GES 01 – Operarios de producción expuestos a ruido',
            'GES 02 – Personal de bodega con manipulación manual de cargas',
            'GES 03 – Personal administrativo usuario de PVD',
            'GES 04 – Técnicos de mantenimiento con riesgo eléctrico',
            'GES 05 – Soldadores expuestos a humos metálicos',
            'GES 06 – Conductores con vibración de cuerpo entero',
            'GES 07 – Personal de limpieza expuesto a químicos',
        ],
        'industrial-hygiene-evaluation' => [
            'Ruido – área de producción',
            'Iluminación – oficinas administrativas',
            'Estrés térmico – bodega de producto terminado',
            'Polvo respirable – área de molienda',
            'Vapores orgánicos – cabina de pintura',
            'Vibración mano-brazo – taller de mantenimiento',
        ],
        'ppe-efficiency-evaluation' => [
            'Protectores auditivos tipo copa',
            'Tapones auditivos de espuma',
            'Respirador media cara con filtro para vapores orgánicos',
            'Guantes de nitrilo',
            'Calzado de seguridad con puntera de acero',
            'Casco de seguridad tipo I',
            'Gafas de seguridad antiempañantes',
            'Arnés de cuerpo completo con línea de vida',
        ],
        'safety-plans' => [
            'Trabajos en altura',
            'Trabajos en caliente',
            'Ingreso a espacios confinados',
            'Trabajos eléctricos con bloqueo y etiquetado',
            'Izaje mecánico de cargas',
            'Manipulación de sustancias químicas peligrosas',
        ],
        'brigade-recruitment-training' => [
            'Brigada contra incendios',
            'Brigada de primeros auxilios',
            'Brigada de evacuación y rescate',
            'Brigada de comunicación',
        ],
        'compliance-evidence-records' => [
            'Reglamento de Higiene y Seguridad aprobado por el MDT',
            'Registro del Comité Paritario de Seguridad e Higiene',
            'Matriz legal de seguridad y salud en el trabajo',
            'Informe anual de gestión de SST en el SUT',
            'Certificado de cumplimiento de obligaciones con el IESS',
            'Registro del médico ocupacional en el SUT',
        ],
        'health-care-records' => [
            'Atenciones de consulta externa',
            'Atenciones de enfermería',
            'Certificados médicos de reposo',
            'Atenciones de emergencia en el trabajo',
            'Consultas de psicología',
        ],
        'occupational-health-policies-records' => [
            'Política de seguridad y salud en el trabajo',
            'Programa de prevención del uso y consumo de drogas',
            'Protocolo de prevención y atención del acoso laboral',
            'Programa de prevención de riesgos psicosociales',
            'Política de inclusión de personas con discapacidad',
        ],
    ];

    /**
     * Processes of the process map.
     *
     * @var list<string>
     */
    private const PROCESSES = [
        'Dirección estratégica',
        'Compras y recepción de materia prima',
        'Producción',
        'Control de calidad',
        'Almacenamiento y despacho',
        'Mantenimiento de equipos e instalaciones',
        'Ventas y atención al cliente',
        'Gestión del talento humano',
        'Gestión de seguridad y salud en el trabajo',
        'Gestión financiera y contable',
        'Tecnologías de la información',
    ];

    /**
     * Descriptions and stage details of the boards of cases, by activity:
     * descriptions by type and details by stage (the first stage has none).
     *
     * @var array<string, array{descriptions: array<string, list<string>>, details: array<string, list<string>>}>
     */
    private const CASES = [
        'work-reintegration-program' => [
            'descriptions' => [
                'lesion_por_at' => ['Fractura de radio distal derecho por caída al mismo nivel en bodega.', 'Esguince grado II de tobillo izquierdo al descender de un montacargas.'],
                'enfermedad_profesional' => ['Síndrome de túnel carpiano bilateral calificado por el IESS.', 'Hipoacusia neurosensorial bilateral calificada como enfermedad profesional.'],
                'enfermedad_comun' => ['Reposo prolongado por cirugía de hernia discal L4-L5.', 'Tratamiento oncológico concluido; retorno con restricciones.'],
            ],
            'details' => [
                'en_rehabilitacion' => ['Inicia 20 sesiones de fisioterapia en el IESS; se define plan de retorno progresivo.', 'Rehabilitación con terapia ocupacional tres veces por semana.'],
                'reinsertado' => ['Reintegrado a su puesto con restricción de carga mayor a 10 kg por 60 días.', 'Reubicado temporalmente en control de calidad hasta completar la recuperación.'],
                'seguimiento_6_meses' => ['Seguimiento a 6 meses sin recaídas; se levantan las restricciones.', 'Evaluación a 6 meses: desempeño adecuado, mantiene pausas activas.'],
            ],
        ],
        'clinical-findings-analysis' => [
            'descriptions' => [
                'hipoacusia_inicial' => ['Audiometría periódica con caída en 4 kHz en oído derecho.', 'Desplazamiento del umbral auditivo respecto a la audiometría de ingreso.'],
                'dermatitis_de_contacto' => ['Lesiones eritematosas en manos tras manipular desengrasantes.', 'Dermatitis en antebrazos en personal de limpieza.'],
                'lumbalgia_recurrente' => ['Tercera consulta del año por lumbalgia mecánica.', 'Dolor lumbar recurrente asociado a levantamiento de sacos.'],
                'alteracion_espirometrica' => ['Patrón obstructivo leve en espirometría de control.', 'Disminución del FEV1 respecto a la evaluación previa.'],
            ],
            'details' => [
                'relacionado_con_exposicion' => ['Pertenece a un GES con exposición por encima del nivel de acción.', 'La exposición del puesto coincide con el hallazgo clínico según la matriz de riesgos.'],
                'analizado' => ['Se revisan mediciones de higiene y antecedentes; se confirma la relación con el puesto.', 'Análisis conjunto con el técnico de SST; se descartan otras causas probables.'],
                'conducta_definida' => ['Se refuerza el uso de EPP y se programa control en 6 meses.', 'Rotación de puesto y derivación a especialista del IESS.'],
            ],
        ],
        'non-occupational-factors-exclusion' => [
            'descriptions' => [
                'hipoacusia' => ['Sospecha de hipoacusia de origen laboral en operario de prensas.'],
                'sindrome_de_tunel_carpiano' => ['Parestesias nocturnas en ambas manos en digitadora.'],
                'lumbalgia' => ['Lumbalgia crónica en auxiliar de bodega.'],
                'dermatitis' => ['Dermatitis de contacto en manos en operario de lavado.'],
            ],
            'details' => [
                'factores_extralaborales_revisados' => ['Se revisan antecedentes, pasatiempos y otros empleos; sin exposición extralaboral relevante.', 'Se descartan diabetes e hipotiroidismo con exámenes de laboratorio.'],
                'causalidad_concluida' => ['Se concluye causalidad laboral probable; se remite al IESS para calificación.', 'Se concluye origen común; seguimiento por medicina general.'],
            ],
        ],
        'occupational-disease-investigation' => [
            'descriptions' => [
                'hipoacusia_neurosensorial' => ['Presunta hipoacusia ocupacional en operario con 12 años en el área de prensas.'],
                'tunel_carpiano' => ['Presunto túnel carpiano en operaria de la línea de empaque.'],
                'asma_ocupacional' => ['Crisis asmáticas durante la jornada en personal de molienda.'],
                'dermatitis' => ['Presunta dermatitis ocupacional por contacto con cemento.'],
            ],
            'details' => [
                'investigada' => ['Investigación con historia laboral, mediciones del puesto y criterio de especialista.', 'Se documenta la exposición con las mediciones de higiene del último año.'],
                'reportada' => ['Aviso de enfermedad profesional presentado al Seguro General de Riesgos del Trabajo.', 'Reporte presentado al IESS con el expediente de salud del trabajador.'],
                'calificada' => ['El Comité de Valuación del IESS califica la enfermedad como profesional.', 'Calificación del IESS recibida; se actualiza el registro de EP.'],
            ],
        ],
        'primary-health-care-program' => [
            'descriptions' => [
                'traumatologia' => ['Consulta por dolor de hombro derecho de dos semanas de evolución.'],
                'medicina_interna' => ['Hipertensión arterial no controlada detectada en consulta.'],
                'oftalmologia' => ['Disminución de agudeza visual en tamizaje.'],
                'salud_mental' => ['Síntomas de ansiedad y trastornos del sueño.'],
            ],
            'details' => [
                'referido' => ['Referido al especialista del IESS con la hoja 053.', 'Derivado a la red pública de salud con cita agendada.'],
                'contrarreferencia' => ['Se recibe la contrarreferencia con diagnóstico y tratamiento.', 'Especialista indica tratamiento y control en tres meses.'],
                'seguimiento_cerrado' => ['Paciente estable con el tratamiento; se cierra el seguimiento.', 'Controles completos; alta por el servicio médico.'],
            ],
        ],
        'occupational-diseases-records' => [
            'descriptions' => [
                'presunta_ep' => ['Presunta enfermedad profesional en espera de calificación del IESS.'],
                'ep_calificada' => ['Enfermedad profesional calificada por el IESS.'],
            ],
            'details' => [
                'documentada' => ['Expediente completo: historia clínica, exámenes y mediciones del puesto.'],
                'conciliada' => ['Registro conciliado con la base del Seguro General de Riesgos del Trabajo.'],
            ],
        ],
        'work-accidents-records' => [
            'descriptions' => [
                'presunto_at' => ['Presunto accidente de trabajo reportado por el supervisor de área.'],
                'at_calificado' => ['Accidente de trabajo calificado por el IESS.'],
            ],
            'details' => [
                'documentado' => ['Se adjunta el aviso, el informe de investigación y el certificado médico.'],
                'conciliado' => ['Registro conciliado con el SGRT y el reporte de ausentismo.'],
            ],
        ],
        'control-entities-records' => [
            'descriptions' => [
                'ministerio_de_salud' => ['Solicitud de registros de vigilancia de la salud de los trabajadores.', 'Requerimiento del plan de vacunación del personal.'],
                'ministerio_del_trabajo' => ['Inspección integral: solicitan el reglamento de higiene y la matriz de riesgos.', 'Requerimiento de los registros de capacitación en SST.'],
                'iess' => ['Auditoría del SGRT: solicitan el registro de accidentes del año.', 'Requerimiento de información de una enfermedad profesional en trámite.'],
            ],
            'details' => [
                'en_preparacion' => ['Se recopilan los registros solicitados con las áreas responsables.'],
                'respondido' => ['Respuesta entregada dentro del plazo con los anexos solicitados.', 'Información enviada por el sistema del ente de control.'],
            ],
        ],
        'quality-improvement-program' => [
            'descriptions' => [
                'audit_finding' => ['La auditoría interna detectó exámenes periódicos vencidos.', 'Hallazgo: los simulacros no tienen informe de evaluación.'],
                'indicator_below_target' => ['Cobertura de capacitación en SST por debajo del 80 %.', 'Índice de frecuencia de accidentes sobre la meta anual.'],
                'employee_suggestion' => ['Los trabajadores piden más pausas activas en el turno nocturno.', 'Sugerencia de mejorar la ventilación del comedor.'],
            ],
            'details' => [
                'planned' => ['Plan de acción con responsables y fechas aprobado por la gerencia.'],
                'executed' => ['Acciones ejecutadas según el plan; se archivan las evidencias.'],
                'effectiveness_verified' => ['El indicador alcanzó la meta en la siguiente medición.', 'La verificación confirma que la causa no se repite.'],
            ],
        ],
        'new-health-services-needs' => [
            'descriptions' => [
                'nuevo_servicio' => ['Implementar consulta de psicología ocupacional una vez por semana.', 'Incorporar un servicio de fisioterapia en planta.'],
                'modificacion_de_servicio' => ['Ampliar el horario del dispensario médico al turno nocturno.', 'Cambiar el laboratorio para los exámenes periódicos.'],
            ],
            'details' => [
                'propuesta' => ['Propuesta presentada a la gerencia con costos y beneficios.'],
                'aprobada' => ['La gerencia aprueba la propuesta e incluye el presupuesto del próximo año.'],
                'implementada' => ['El servicio funciona desde este mes; se informa a los trabajadores.'],
            ],
        ],
    ];

    public function run(): void
    {
        $this->today = now();
        $this->activities = SisatActivity::with('module')->get()->keyBy('slug');

        if ($this->activities->isEmpty()) {
            return;
        }

        ModuleChecker::flush();

        foreach (Company::with(['ciiu', 'workspaces.positions'])->get() as $company) {
            DB::transaction(fn () => $this->seedCompany($company));
        }
    }

    private function seedCompany(Company $company): void
    {
        $this->company = $company;
        $this->maturity = fake()->randomFloat(2, 0.35, 0.95);
        $this->employees = $company->employees()
            ->with(['workspace', 'position', 'absence', 'currentVulnerability.vulnerabilityGroup'])
            ->get();
        $this->userIds = DB::table(config('permission.table_names.model_has_roles'))
            ->where(config('permission.column_names.team_foreign_key'), $company->id)
            ->pluck(config('permission.column_names.model_morph_key'))
            ->unique()
            ->values();

        if ($this->employees->isEmpty()) {
            return;
        }

        // The exposure groups go first: other checklists list them.
        $seeders = [
            'process-mapping' => fn (SisatActivity $activity) => $this->processMapping($activity),
            'general-diagnosis' => fn () => $this->diagnoses('general_diagnosis', 'Diagnóstico general de salud'),
            'physical-diagnosis' => fn () => $this->diagnoses('physical_diagnosis', 'Diagnóstico de salud física'),
            'mental-diagnosis' => fn () => $this->diagnoses('mental_diagnosis', 'Diagnóstico de salud mental'),
            'data-review' => fn (SisatActivity $activity) => $this->dataReview($activity),
            'management-planning' => fn (SisatActivity $activity) => $this->managementPlanning($activity),
            'accident-investigation-procedure' => fn (SisatActivity $activity) => $this->accidentInvestigation($activity),
            'exposure-groups-identification' => fn (SisatActivity $activity) => $this->enteredChecklist($activity),
            'work-hazard-baseline' => fn (SisatActivity $activity) => $this->givenChecklist($activity, 'position', $company->workspaces->flatMap->positions->pluck('id')),
            'occupational-exams-matrix' => fn (SisatActivity $activity) => $this->givenChecklist($activity, 'workspace', $company->workspaces->pluck('id')),
            'emergency-contingency-plans' => fn (SisatActivity $activity) => $this->givenChecklist($activity, 'workspace', $company->workspaces->pluck('id')),
            'internal-audit-compliance' => fn (SisatActivity $activity) => $this->givenChecklist($activity, 'module', $this->applicableModuleIds()),
            'exposure-agents-analysis' => fn (SisatActivity $activity) => $this->givenChecklist($activity, 'ges', $this->exposureGroupIds()),
            'similar-exposure-groups-diseases' => fn (SisatActivity $activity) => $this->givenChecklist($activity, 'ges', $this->exposureGroupIds()),
            'occupational-exposure-records' => fn (SisatActivity $activity) => $this->givenChecklist($activity, 'ges', $this->exposureGroupIds()),
            'hierarchy-risk-controls' => fn (SisatActivity $activity) => $this->riskControls($activity),
        ];

        foreach (array_keys(self::ENTERED_ITEMS) as $slug) {
            $seeders[$slug] ??= fn (SisatActivity $activity) => $this->enteredChecklist($activity);
        }

        foreach (array_keys(config('sisat_boards')) as $key) {
            $slug = str_replace('_', '-', $key);
            $seeders[$slug] ??= match (config("sisat_boards.{$key}.pattern")) {
                'cases' => fn (SisatActivity $activity) => $this->caseBoard($activity),
                'workers' => fn (SisatActivity $activity) => $this->workersBoard($activity),
                'program' => fn (SisatActivity $activity) => $this->programBoard($activity),
                'report' => fn (SisatActivity $activity) => $this->reportBoard($activity),
                'document' => fn (SisatActivity $activity) => $this->documentBoard($activity),
                'schedule' => fn (SisatActivity $activity) => $this->scheduleBoard($activity),
                default => null,
            };
        }

        foreach (array_filter($seeders) as $slug => $seeder) {
            $activity = $this->activities->get($slug);

            if ($activity !== null && ModuleChecker::checkActivity($company, $activity)) {
                $seeder($activity);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Orientación y planificación
    |--------------------------------------------------------------------------
    */

    private function processMapping(SisatActivity $activity): void
    {
        foreach (fake()->randomElements(self::PROCESSES, fake()->numberBetween(6, count(self::PROCESSES))) as $process) {
            $createdAt = $this->pastDate(14, 6);
            $result = $this->createResult($activity, ['name' => $process, 'process_map' => null], $createdAt);

            if (fake()->boolean($this->percent())) {
                $mappedAt = $this->dateAfter($createdAt, 5, 60);
                $data = $result->data;
                $data['process_map'] = $this->attachDocument($result, "Mapa de proceso - {$process}.pdf", "Mapa del proceso: {$process}", [
                    'Entradas, actividades, salidas y responsables del proceso.',
                    'Peligros asociados a cada actividad y puestos que intervienen.',
                ], $mappedAt);
                $this->updateResult($result, $data, $mappedAt);
            }
        }
    }

    /**
     * The diagnosis of an employee is one of their documents; it is current
     * for a year, so some of them are older and no longer count.
     */
    private function diagnoses(string $key, string $title): void
    {
        foreach ($this->employees as $employee) {
            if (! fake()->boolean($this->percent())) {
                continue;
            }

            $uploadedAt = fake()->boolean(90) ? $this->pastDate(11) : $this->pastDate(20, 13);
            $name = trim($employee->display_name(true));

            $this->attachDocument($employee, "{$title} - {$name}.pdf", "{$title}", [
                "Trabajador: {$name}",
                "Puesto: {$employee->position?->name}",
                'Conclusión: '.fake()->randomElement(['sin hallazgos relevantes', 'hallazgos leves en seguimiento', 'requiere control en seis meses']),
            ], $uploadedAt, $key);
        }
    }

    /**
     * Work accidents and occupational diseases come from the absences of the
     * last year; incidents have no absence.
     */
    private function dataReview(SisatActivity $activity): void
    {
        $cases = $this->absencesOf([AbsenceCause::WORK_ACCIDENT, AbsenceCause::OCCUPATIONAL_DISEASE])
            ->map(fn (Absence $absence) => [
                'type' => $absence->cause === AbsenceCause::WORK_ACCIDENT ? WorkIncidentType::WORK_ACCIDENT : WorkIncidentType::OCCUPATIONAL_DISEASE,
                'employee' => $absence->employee_id,
                'date' => $absence->starts_on->copy(),
            ])
            ->concat($this->incidents(fake()->numberBetween(1, 4), WorkIncidentType::INCIDENT));

        $details = [
            WorkIncidentStatus::CLASSIFIED->value => [
                WorkIncidentType::WORK_ACCIDENT->value => ['Accidente de trabajo: golpe contra objeto (forma OIT 3.2), lesión en mano.', 'Accidente de trabajo: caída al mismo nivel (forma OIT 1.2), esguince de tobillo.', 'Accidente de trabajo: sobreesfuerzo (forma OIT 5.1), lumbalgia aguda.'],
                WorkIncidentType::OCCUPATIONAL_DISEASE->value => ['Enfermedad del sistema osteomuscular de la lista OIT (2.3), en estudio de causalidad.', 'Hipoacusia provocada por ruido (lista OIT 2.1.1).'],
                WorkIncidentType::INCIDENT->value => ['Incidente sin lesión: casi caída de carga desde estantería.', 'Incidente sin lesión: derrame menor de solvente contenido en bandeja.'],
            ],
            WorkIncidentStatus::ANALYZED->value => ['Causas: falta de orden en el pasillo y calzado inadecuado. Se recomienda señalización y control diario de orden y limpieza.', 'Causas: procedimiento no actualizado y falta de supervisión. Se recomienda capacitar al personal y actualizar el procedimiento.', 'Causas: equipo sin guarda de protección. Se recomienda instalar la guarda e inspeccionar los equipos similares.'],
        ];

        foreach ($cases as $case) {
            $type = $case['type'];
            $this->createCase($activity, 'work_incident', $type->value, $case['employee'], $case['date'], $this->incidentDescription($type->value), WorkIncidentStatus::class, fn (StepFlow $stage) => fake()->randomElement(
                $stage === WorkIncidentStatus::CLASSIFIED ? $details[$stage->value][$type->value] : $details[$stage->value]
            ));
        }
    }

    private function managementPlanning(SisatActivity $activity): void
    {
        $changes = [
            [ManagementPlanningType::NEW_MACHINE, 'Adquisición de un montacargas eléctrico para la bodega.'],
            [ManagementPlanningType::NEW_MACHINE, 'Instalación de una nueva prensa hidráulica en producción.'],
            [ManagementPlanningType::NEW_WORK_METHOD, 'Cambio a turnos rotativos de 12 horas en la planta.'],
            [ManagementPlanningType::NEW_WORK_METHOD, 'Implementación de teletrabajo parcial en el área administrativa.'],
            [ManagementPlanningType::NEW_SUBSTANCE, 'Cambio de desengrasante por uno con base cítrica.'],
            [ManagementPlanningType::NEW_SUBSTANCE, 'Uso de un nuevo sellador con isocianatos en mantenimiento.'],
            [ManagementPlanningType::ADDITION_OF_PERSONAL, 'Incorporación de operarios temporales para la temporada alta.'],
            [ManagementPlanningType::NEW_SERVICE, 'Contratación del servicio externo de alimentación en planta.'],
            [ManagementPlanningType::NEW_ACTIVITY, 'Apertura de un nuevo centro de distribución en Durán.'],
        ];
        $details = [
            ManagementPlanningStatus::EVALUATED->value => ['Riesgos identificados: ruido, atrapamiento y sobreesfuerzo.', 'Riesgos identificados: exposición a vapores y contacto dérmico.', 'Riesgos identificados: fatiga, trabajo nocturno y carga mental.'],
            ManagementPlanningStatus::MEASURES_DEFINED->value => ['Guardas de protección, capacitación previa y protectores auditivos; responsable: jefe de mantenimiento.', 'Hoja de seguridad, ventilación localizada y guantes de nitrilo; responsable: supervisor de planta.', 'Evaluación médica de ingreso y plan de pausas activas; responsable: médico ocupacional.'],
            ManagementPlanningStatus::AUTHORIZED->value => ['Autorizado con la condición de capacitar al personal antes del inicio.', 'Autorizado; se verificará la implementación de las medidas en 30 días.'],
        ];

        foreach (fake()->randomElements($changes, fake()->numberBetween(2, 5)) as [$type, $description]) {
            $this->createCase($activity, 'type', $type->value, $this->employees->random()->id, $this->pastDate(10), $description, ManagementPlanningStatus::class,
                fn (StepFlow $stage) => fake()->randomElement($details[$stage->value]));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Accidentes de trabajo
    |--------------------------------------------------------------------------
    */

    /**
     * The accidents with leave come from the absences by work accident; the
     * notice to the IESS is due in 10 working days, and some are late.
     */
    private function accidentInvestigation(SisatActivity $activity): void
    {
        $cases = $this->absencesOf([AbsenceCause::WORK_ACCIDENT])
            ->map(fn (Absence $absence) => [
                'type' => AccidentInvestigationProcedureType::ACCIDENT_WITH_LEAVE,
                'employee' => $absence->employee_id,
                'date' => $absence->starts_on->copy(),
            ])
            ->concat($this->incidents(fake()->numberBetween(1, 3), AccidentInvestigationProcedureType::ACCIDENT_WITHOUT_LEAVE))
            ->concat($this->incidents(fake()->numberBetween(1, 3), AccidentInvestigationProcedureType::INCIDENT));

        foreach ($cases as $case) {
            $type = $case['type'];
            $stageDate = function (StepFlow $stage, Carbon $previous) use ($case): Carbon {
                return $stage === AccidentInvestigationProcedureStep::SOCIAL_SECURITY
                    ? $case['date']->copy()->addWeekdays(fake()->boolean(85) ? fake()->numberBetween(1, 9) : fake()->numberBetween(11, 15))
                    : $this->dateAfter($previous, 3, 25);
            };

            $result = $this->createCase($activity, 'work_incident', $type->value, $case['employee'], $case['date'], $this->incidentDescription($type->value), AccidentInvestigationProcedureStep::class,
                fn (StepFlow $stage) => match ($stage) {
                    AccidentInvestigationProcedureStep::SOCIAL_SECURITY => $type->isAccident()
                        ? 'Aviso de accidente de trabajo presentado al SGRT del IESS, N.º '.fake()->numerify('AT-2026-#####').'.'
                        : 'No aplica: incidente sin lesión, no se notifica al IESS.',
                    AccidentInvestigationProcedureStep::INVESTIGATED => fake()->randomElement([
                        'Causa inmediata: acto subestándar al omitir el bloqueo del equipo. Causa básica: falta de entrenamiento. Acción: capacitación en LOTO.',
                        'Causa inmediata: piso húmedo sin señalizar. Causa básica: programa de limpieza sin control. Acción: señalización y verificación diaria.',
                        'Causa inmediata: herramienta en mal estado. Causa básica: falta de inspección preuso. Acción: lista de chequeo de herramientas.',
                    ]),
                    default => fake()->randomElement([
                        'Acciones correctivas cerradas; la inspección de seguimiento confirma su eficacia.',
                        'Se verificó la implementación de las acciones; no se repitieron eventos similares.',
                    ]),
                }, $stageDate);

            $this->closeAccidentEarly($result);
        }
    }

    /**
     * Closes some of the cases still open with a reason, as AccidentClosure
     * reads it: most incidents as not applicable, some notified accidents as
     * qualified by the IESS and a few cases as erroneous.
     */
    private function closeAccidentEarly(SisatResult $result): void
    {
        if ((new AccidentClosure($result))->isClosed()) {
            return;
        }

        $isIncident = $result->data['work_incident'] === AccidentInvestigationProcedureType::INCIDENT->value;
        $notified = (new AccidentNotice($result))->presentedOn() !== null;

        $reason = match (true) {
            $isIncident && fake()->boolean(60) => AccidentClosureReason::NOT_APPLICABLE,
            ! $isIncident && $notified && fake()->boolean(35) => AccidentClosureReason::IESS_QUALIFIED,
            fake()->boolean(8) => AccidentClosureReason::ERRONEOUS,
            default => null,
        };

        if ($reason === null) {
            return;
        }

        $lastDate = collect($result->data['stages'])->max(fn (array $stage) => $stage['date'] ?? $result->data['date']);
        $at = $this->dateAfter(Carbon::parse($lastDate), 1, 20);
        $details = match ($reason) {
            AccidentClosureReason::NOT_APPLICABLE => 'Incidente sin lesión ni daño: no requiere aviso ni investigación formal.',
            AccidentClosureReason::IESS_QUALIFIED => 'El SGRT del IESS calificó el accidente; se archiva el expediente con su resolución.',
            AccidentClosureReason::ERRONEOUS => 'Registro duplicado por error; el suceso ya consta en otro expediente.',
        };

        $this->updateResult($result, [
            ...$result->data,
            'closure' => [...$this->stamp($at), 'reason' => $reason->value, 'date' => $at->toDateString(), 'details' => $details, 'document' => null],
        ], $at);
    }

    /*
    |--------------------------------------------------------------------------
    | Listas de pasos
    |--------------------------------------------------------------------------
    */

    /**
     * Checklist whose items come from another module (positions, workspaces,
     * modules or exposure groups): a record per item.
     *
     * @param  Collection<int, int>  $ids
     */
    private function givenChecklist(SisatActivity $activity, string $subject, Collection $ids): void
    {
        foreach ($ids as $id) {
            $this->createChecklistItem($activity, [$subject => ['id' => (int) $id]]);
        }
    }

    private function enteredChecklist(SisatActivity $activity): void
    {
        $items = self::ENTERED_ITEMS[$activity->slug];
        $count = min(count($items), fake()->numberBetween(3, count($items)));

        foreach (array_slice($items, 0, $count) as $name) {
            $this->createChecklistItem($activity, ['item' => ['name' => $name]]);
        }
    }

    /**
     * Steps are checked in order: the record reaches the first steps of its
     * enum, each one some days after the previous.
     *
     * @param  array<string, array<string, mixed>>  $subject
     */
    private function createChecklistItem(SisatActivity $activity, array $subject): void
    {
        $steps = $this->stepsOf($activity);
        $createdAt = $this->pastDate(12, 3);
        $result = $this->createResult($activity, [...$subject, 'status' => null, 'stages' => []], $createdAt);

        $data = $result->data;
        $at = $createdAt;
        $evidences = [];

        foreach (array_slice($steps::cases(), 0, $this->reachedSteps(count($steps::cases()))) as $step) {
            $at = $this->dateAfter($at, 2, 40);
            $data['stages'][$step->value] = $this->stamp($at);
            $data['status'] = $step->value;

            if (fake()->boolean(25)) {
                $name = $subject['item']['name'] ?? $activity->name;
                $evidences[] = [...$this->attachDocument($result, Str::slug($step->label()).'-'.Str::random(4).'.pdf', $step->label(), [
                    Str::limit($name, 90),
                    'Evidencia del paso registrada por el responsable de la actividad.',
                ], $at), 'step' => $step->value];
            }
        }

        if ($evidences !== []) {
            $data['evidences'] = $evidences;
        }

        $this->updateResult($result, $data, $at);
    }

    /**
     * @return class-string<StepFlow>
     */
    private function stepsOf(SisatActivity $activity): string
    {
        return 'App\\Enums\\'.Str::studly($activity->slug).'Step';
    }

    /*
    |--------------------------------------------------------------------------
    | Tableros de casos
    |--------------------------------------------------------------------------
    */

    private function caseBoard(SisatActivity $activity): void
    {
        $config = config('sisat_boards.'.str_replace('-', '_', $activity->slug));
        $texts = self::CASES[$activity->slug];
        $stages = array_keys($config['stages']);
        $count = fake()->numberBetween(2, max(3, min(10, intdiv($this->employees->count(), 15))));

        for ($i = 0; $i < $count; $i++) {
            $type = fake()->randomElement(array_keys($config['types']));
            $date = $this->pastDate(10);
            $result = $this->createResult($activity, [
                'type' => $type,
                'employee' => $config['employee'] ? ['id' => $this->employees->random()->id] : null,
                'date' => $date->toDateString(),
                'description' => fake()->randomElement($texts['descriptions'][$type]),
                'status' => $stages[0],
                'stages' => [$stages[0] => $this->stamp($date)],
            ], $date);

            $this->advanceCase($result, $stages, $date, fn (string $stage) => fake()->randomElement($texts['details'][$stage]));
        }
    }

    /**
     * A case of a board whose stages are an enum.
     *
     * @param  class-string<StepFlow>  $stages
     * @param  callable(StepFlow): string  $details
     * @param  (callable(StepFlow, Carbon): Carbon)|null  $stageDate
     */
    private function createCase(SisatActivity $activity, string $typeField, string $type, int $employeeId, Carbon $date, string $description, string $stages, callable $details, ?callable $stageDate = null): SisatResult
    {
        $first = $stages::cases()[0]->value;
        $result = $this->createResult($activity, [
            $typeField => $type,
            'employee' => ['id' => $employeeId],
            'date' => $date->toDateString(),
            'description' => $description,
            'status' => $first,
            'stages' => [$first => $this->stamp($date)],
        ], $date);

        $this->advanceCase(
            $result,
            array_column($stages::cases(), 'value'),
            $date,
            fn (string $stage) => $details($stages::from($stage)),
            $stageDate ? fn (string $stage, Carbon $previous) => $stageDate($stages::from($stage), $previous) : null,
        );

        return $result;
    }

    /**
     * Moves the case through its next stages while the maturity of the
     * company allows it and the dates do not pass today.
     *
     * @param  list<string>  $stages
     * @param  callable(string): string  $details
     * @param  (callable(string, Carbon): Carbon)|null  $stageDate
     */
    private function advanceCase(SisatResult $result, array $stages, Carbon $date, callable $details, ?callable $stageDate = null): void
    {
        $data = $result->data;
        $previous = $date;

        foreach (array_slice($stages, 1, $this->reachedSteps(count($stages) - 1)) as $stage) {
            $at = $stageDate ? $stageDate($stage, $previous) : $this->dateAfter($previous, 3, 30);

            if ($at->greaterThan($this->today)) {
                break;
            }

            $text = $details($stage);
            $data['status'] = $stage;
            $data['stages'][$stage] = [
                ...$this->stamp($at),
                'date' => $at->toDateString(),
                'details' => $text,
                'document' => fake()->boolean(35)
                    ? $this->attachDocument($result, Str::slug($stage).'-'.$result->id.'.pdf', Str::headline($stage), [$text], $at)
                    : null,
            ];
            $previous = $at;
        }

        $this->updateResult($result, $data, $previous);
    }

    /*
    |--------------------------------------------------------------------------
    | Tableros por trabajador
    |--------------------------------------------------------------------------
    */

    /**
     * A record per employee of the population of the board, with fields and
     * a state that agree with each other.
     */
    private function workersBoard(SisatActivity $activity): void
    {
        $population = match ($activity->slug) {
            'preemployment-medical-exam' => $this->employees->random(max(1, (int) round($this->employees->count() * 0.12))),
            'exit-medical-exam' => $this->employees->random(max(1, (int) round($this->employees->count() * 0.05))),
            'reintegration-medical-exam' => $this->employees->filter(fn (Employee $employee) => $this->longAbsence($employee) !== null),
            'vulnerable-groups-followup' => $this->employees->filter(fn (Employee $employee) => $this->vulnerabilityCondition($employee) !== null),
            'immunization-program' => $this->exposedEmployees(),
            default => $this->employees->filter(fn () => fake()->boolean(min(100, $this->percent() + 10))),
        };

        foreach ($population as $employee) {
            $record = $this->workerRecord($activity->slug, $employee);
            $date = Carbon::parse($record['date']);
            $data = $this->stamp($date) + [
                'employee' => ['id' => $employee->id],
                'state' => $record['state'],
                'date' => $record['date'],
                'fields' => $record['fields'],
                'notes' => $record['notes'] ?? null,
                'document' => null,
                'history' => [],
            ];

            if (isset($record['history'])) {
                $data['history'][] = $this->stamp(Carbon::parse($record['history']['date'])) + $record['history'] + [
                    'employee' => ['id' => $employee->id],
                    'notes' => null,
                    'document' => null,
                ];
            }

            $result = $this->createResult($activity, $data, $date);

            if (fake()->boolean(10)) {
                $data['document'] = $this->attachDocument($result, 'Registro-'.Str::slug($employee->display_name(true)).'.pdf', $activity->name, [
                    'Trabajador: '.trim($employee->display_name(true)),
                    'Fecha: '.$record['date'],
                ], $date);
                $this->updateResult($result, $data, $date);
            }
        }
    }

    /**
     * Date, state and fields of the record of an employee, by activity.
     *
     * @return array{date: string, state: string, fields: array<string, string>, notes?: string|null, history?: array<string, mixed>}
     */
    private function workerRecord(string $slug, Employee $employee): array
    {
        $complies = fake()->boolean($this->percent());

        switch ($slug) {
            case 'medical-psychological-evaluation':
                $date = $complies ? $this->pastDate(10) : $this->pastDate(14, 11);
                $expires = $date->copy()->addYear();

                return [
                    'date' => $date->toDateString(),
                    'state' => match (true) {
                        $expires->lessThan($this->today) => 'vencido',
                        $expires->lessThan($this->today->copy()->addDays(45)) => 'por_vencer',
                        default => 'certificado_vigente',
                    },
                    'fields' => [
                        'aptitud' => fake()->randomElement(['Apto', 'Apto', 'Apto', 'Apto', 'Apto con restricción', 'No apto']),
                        'vence' => $expires->toDateString(),
                    ],
                ];

            case 'preemployment-medical-exam':
                $start = $this->pastDate(11);
                $evaluated = $complies ? $start->copy()->subDays(fake()->numberBetween(2, 10)) : $start->copy()->addDays(fake()->numberBetween(3, 20));
                $pending = ! $complies && fake()->boolean(40);

                return [
                    'date' => $pending ? $start->toDateString() : $evaluated->min($this->today)->toDateString(),
                    'state' => $complies ? 'antes_del_inicio' : ($pending ? 'pendiente' : 'despues_del_inicio'),
                    'fields' => array_filter([
                        'fecha_de_inicio' => $start->toDateString(),
                        'evaluado_el' => $pending ? null : $evaluated->min($this->today)->toDateString(),
                    ]),
                ];

            case 'periodic-medical-exam':
                $scheduled = $this->pastDate(11);
                $state = $complies ? 'realizada' : fake()->randomElement(['programada', 'atrasada']);
                $last = $state === 'realizada' ? $this->dateAfter($scheduled, 0, 20) : $scheduled->copy()->subYear();

                return [
                    'date' => $last->toDateString(),
                    'state' => $state,
                    'fields' => [
                        'programada' => ($state === 'programada' ? $this->today->copy()->addDays(fake()->numberBetween(5, 60)) : $scheduled)->toDateString(),
                        'ultima_evaluacion' => $last->toDateString(),
                    ],
                    'history' => $state === 'realizada' ? [
                        'state' => 'realizada',
                        'date' => $last->copy()->subYear()->toDateString(),
                        'fields' => ['programada' => $scheduled->copy()->subYear()->toDateString(), 'ultima_evaluacion' => $last->copy()->subYear()->toDateString()],
                    ] : null,
                ];

            case 'reintegration-medical-exam':
                $absence = $this->longAbsence($employee);
                $return = $absence->ends_on->copy()->addDay();
                $state = $complies ? 'evaluado_antes_del_retorno' : ($return->greaterThan($this->today) ? 'pendiente' : 'retorno_sin_evaluacion');

                return [
                    'date' => ($complies ? $return->copy()->subDays(fake()->numberBetween(1, 3)) : $return)->min($this->today)->toDateString(),
                    'state' => $state,
                    'fields' => [
                        'dias_de_ausencia' => $this->closestOption($absence->days(), ['15', '21', '30', '45', '60']),
                        'fecha_de_retorno' => $return->toDateString(),
                    ],
                ];

            case 'exit-medical-exam':
                $leaves = $this->pastDate(10);

                return [
                    'date' => $leaves->toDateString(),
                    'state' => $complies ? 'en_plazo' : fake()->randomElement(['dentro_de_los_5_dias', 'fuera_de_plazo']),
                    'fields' => [
                        'fecha_de_salida' => $leaves->toDateString(),
                        'evaluacion' => $complies ? fake()->randomElement(['Retiro ≤ 5 días', 'Periódica ≤ 12 meses']) : 'Sin evaluación',
                    ],
                ];

            case 'vulnerable-groups-followup':
                $date = $this->pastDate($complies ? 3 : 9);

                return [
                    'date' => $date->toDateString(),
                    'state' => $complies ? 'con_plan_vigente' : 'sin_plan',
                    'fields' => [
                        'condicion' => $this->vulnerabilityCondition($employee),
                        'ultimo_seguimiento' => $date->toDateString(),
                    ],
                    'notes' => $complies ? fake()->randomElement(['Adaptación del puesto y control médico mensual.', 'Plan de seguimiento acordado con el trabajador.', 'Reubicación temporal en tareas sin carga física.']) : null,
                ];

            case 'immunization-program':
                $state = $complies ? 'esquema_completo' : fake()->randomElement(['en_curso', 'sin_iniciar']);

                return [
                    'date' => $this->pastDate(10)->toDateString(),
                    'state' => $state,
                    'fields' => array_filter([
                        'vacuna' => fake()->randomElement(['Tétanos', 'Hepatitis B', 'Influenza', 'Fiebre amarilla']),
                        'dosis' => match ($state) {
                            'esquema_completo' => fake()->randomElement(['3/3', 'Única']),
                            'en_curso' => fake()->randomElement(['1/3', '2/3']),
                            default => null,
                        },
                    ]),
                ];

            case 'risk-communication-worker':
                return [
                    'date' => $this->pastDate(11)->toDateString(),
                    'state' => $complies ? 'informado' : 'pendiente',
                    'fields' => [
                        'ficha_de_riesgos' => $complies ? 'Firmada' : fake()->randomElement(['Firmada', 'Pendiente']),
                        'resultados_entregados' => $complies ? 'Sí' : 'No',
                    ],
                ];

            case 'first-response-training':
                return [
                    'date' => $this->pastDate(11)->toDateString(),
                    'state' => $complies ? 'entrenado' : 'pendiente',
                    'fields' => [
                        'primera_respuesta' => $complies ? 'Entrenado' : 'Pendiente',
                        'primeros_auxilios_psicologicos' => $complies || fake()->boolean(30) ? 'Entrenado' : 'Pendiente',
                    ],
                ];

            default: // health-records-updating
                return [
                    'date' => $this->pastDate(11)->toDateString(),
                    'state' => $complies ? 'completo' : 'incompleto',
                    'fields' => [
                        'evaluaciones' => $complies ? 'Completas' : fake()->randomElement(['Completas', 'Faltan']),
                        'examenes' => $complies ? 'Completos' : 'Faltan',
                    ],
                ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Programas, informes, documentos, cronogramas y controles
    |--------------------------------------------------------------------------
    */

    /**
     * The annual program of the activity: this year, some activities of last
     * year and the first ones of the next.
     */
    private function programBoard(SisatActivity $activity): void
    {
        $key = str_replace('-', '_', $activity->slug);
        $isTraining = config("sisat_boards.{$key}.training", false);
        $names = config("sisat_boards.{$key}.suggestions");
        $year = $this->today->year;
        $plan = [];

        foreach ([$year - 1 => fake()->numberBetween(2, 4), $year => fake()->numberBetween(4, 8), $year + 1 => fake()->numberBetween(1, 2)] as $planYear => $count) {
            foreach (range(1, $count) as $_) {
                $plan[] = [$planYear, fake()->numberBetween(1, $planYear > $year ? 4 : 12), fake()->randomElement($names)];
            }
        }

        foreach ($plan as [$planYear, $month, $name]) {
            $monthStart = Carbon::create($planYear, $month, 1);
            $invited = $this->invitedFor($activity->slug);
            $createdAt = $monthStart->copy()->subDays(fake()->numberBetween(10, 45))->min($this->today);
            $result = $this->createResult($activity, [
                'activity' => ['name' => $name],
                'year' => $planYear,
                'month' => $month,
                'invited' => $invited,
                'execution' => null,
            ], $createdAt);

            $isDue = $monthStart->lessThanOrEqualTo($this->today);

            if (! $isDue || ! fake()->boolean($planYear < $year ? 90 : $this->percent())) {
                continue;
            }

            $date = $monthStart->copy()->addDays(fake()->numberBetween(0, $monthStart->daysInMonth - 1))->min($this->today);
            $participants = (int) round($invited * fake()->randomFloat(2, 0.6, 1));
            $execution = $this->stamp($date) + [
                'date' => $date->toDateString(),
                'participants' => $participants,
                'invited' => $invited,
                'document' => fake()->boolean(40)
                    ? $this->attachDocument($result, 'Registro de asistencia - '.Str::slug($name).'-'.$result->id.'.pdf', $name, [
                        "Registro de asistencia: {$participants} de {$invited} trabajadores.",
                        'Fecha de ejecución: '.$date->toDateString(),
                    ], $date)
                    : null,
            ];

            if ($isTraining) {
                $evaluated = (int) round($participants * fake()->randomFloat(2, 0.8, 1));
                $execution += [
                    'modality' => fake()->randomElement(TrainingModality::cases())->value,
                    'evaluated' => $evaluated,
                    'approved' => (int) round($evaluated * fake()->randomFloat(2, 0.75, 1)),
                ];
            }

            $this->updateResult($result, [...$result->data, 'execution' => $execution], $date);
        }
    }

    /**
     * The reports of the periods already closed are issued; the one of the
     * period in course has some sections done.
     */
    private function reportBoard(SisatActivity $activity): void
    {
        $key = str_replace('-', '_', $activity->slug);
        $sections = array_keys(config("sisat_boards.{$key}.sections"));
        $year = $this->today->year;
        $isSemiannual = str_contains(config("sisat_boards.{$key}.suggestions.0"), 'semestre');
        $periods = $isSemiannual
            ? [
                ["{$year} – semestre 2", Carbon::create($year, 7, 1)],
                ["{$year} – semestre 1", Carbon::create($year, 1, 1)],
                ['%d – semestre 2', Carbon::create($year - 1, 7, 1)],
            ]
            : [["Informe {$year}", Carbon::create($year, 1, 1)], ['Informe %d', Carbon::create($year - 1, 1, 1)]];

        foreach ($periods as $index => [$label, $start]) {
            $label = sprintf($label, $year - 1);
            $closesAt = $start->copy()->addMonths($isSemiannual ? 6 : 12);
            $isClosed = $closesAt->lessThanOrEqualTo($this->today);
            $createdAt = $start->copy()->addDays(fake()->numberBetween(5, 40))->min($this->today);
            $result = $this->createResult($activity, ['period' => ['label' => $label], 'sections' => [], 'issued' => null], $createdAt);

            $doneSections = $isClosed && ($index > 0 || fake()->boolean($this->percent()))
                ? count($sections)
                : (int) floor(count($sections) * $this->maturity * fake()->randomFloat(2, 0.3, 1));
            $at = $createdAt;
            $data = $result->data;

            foreach (array_slice($sections, 0, $doneSections) as $section) {
                $at = $this->dateAfter($at, 3, 25);
                $data['sections'][$section] = $this->stamp($at);
            }

            if ($doneSections === count($sections) && $isClosed) {
                $issuedAt = $closesAt->copy()->addDays(fake()->numberBetween(10, 45))->min($this->today)->max($at);
                $recipient = fake()->randomElement(['Gerencia General', 'Comité Paritario de Seguridad e Higiene', 'Representante legal']);
                $data['issued'] = $this->stamp($issuedAt) + [
                    'date' => $issuedAt->toDateString(),
                    'to' => $recipient,
                    'document' => $this->attachDocument($result, "Constancia de entrega - {$activity->slug} - {$label}.pdf", "{$activity->name}", [
                        "Período: {$label}",
                        "Entregado a: {$recipient}",
                    ], $issuedAt),
                ];
                $at = $issuedAt;
            }

            $this->updateResult($result, $data, $at);
        }
    }

    /**
     * The single document of the company, in the stage its maturity allows.
     */
    private function documentBoard(SisatActivity $activity): void
    {
        $key = str_replace('-', '_', $activity->slug);
        $checklist = array_keys(config("sisat_boards.{$key}.checklist"));
        $name = config("sisat_boards.{$key}.suggestions.0");
        $createdAt = $this->pastDate(11, 6);
        $stage = DocumentStage::cases()[$this->reachedSteps(count(DocumentStage::cases()) - 1)];
        $result = $this->createResult($activity, [
            'stage' => DocumentStage::DRAFT->value,
            'stages' => [DocumentStage::DRAFT->value => $this->stamp($createdAt)],
            'checks' => [],
            'versions' => [],
        ], $createdAt);

        $data = $result->data;
        $at = $createdAt;
        $checked = $stage->needsAllContents() ? $checklist : array_slice($checklist, 0, (int) floor(count($checklist) * $this->maturity));

        foreach ($checked as $content) {
            $at = $this->dateAfter($at, 1, 10);
            $data['checks'][$content] = $this->stamp($at);
        }

        foreach (range(1, fake()->numberBetween(1, 3)) as $version) {
            $at = $this->dateAfter($at, 5, 30);
            $data['versions'][] = $this->stamp($at) + [
                'name' => "{$name} v{$version}.0",
                'notes' => $version === 1 ? 'Versión inicial.' : fake()->randomElement(['Se actualizan responsables y teléfonos de emergencia.', 'Incorpora observaciones del comité paritario.', 'Ajustes tras el último simulacro.']),
                'document' => $this->attachDocument($result, Str::slug($name)."-v{$version}.pdf", "{$name} v{$version}.0", [
                    'Documento de la empresa '.$this->company->name.'.',
                ], $at),
            ];
        }

        foreach (DocumentStage::cases() as $documentStage) {
            if ($documentStage->isFirst() || $documentStage->position() > $stage->position()) {
                continue;
            }

            $at = $this->dateAfter($at, 2, 15);
            $data['stage'] = $documentStage->value;
            $data['stages'][$documentStage->value] = $this->stamp($at);
        }

        $this->updateResult($result, $data, $at);
    }

    /**
     * The items of the schedule and their verifications of the months that
     * already arrived.
     */
    private function scheduleBoard(SisatActivity $activity): void
    {
        $key = str_replace('-', '_', $activity->slug);
        $names = config("sisat_boards.{$key}.suggestions");
        $findings = [
            'Filtros saturados; se programa el cambio.',
            'Falta el registro de limpieza de la semana.',
            'Señalización deteriorada; se solicita reposición.',
            'Presión fuera de rango; se notifica a mantenimiento.',
        ];

        foreach (fake()->randomElements($names, fake()->numberBetween(3, count($names))) as $name) {
            $frequency = fake()->randomElement([VerificationFrequency::MONTHLY, VerificationFrequency::QUARTERLY, VerificationFrequency::QUARTERLY, VerificationFrequency::SEMIANNUAL]);
            $start = Carbon::create($this->today->year - fake()->numberBetween(0, 1), fake()->numberBetween(1, 3), 1);
            $result = $this->createResult($activity, [
                'system' => ['name' => $name, 'frequency' => $frequency->value, 'start' => $start->format('Y-m')],
                'verifications' => [],
            ], $start->copy()->subDays(fake()->numberBetween(5, 20)));

            $schedule = new ControlSystemSchedule($result);
            $data = $result->data;
            $at = $start;

            for ($month = $start->copy(); $month->lessThanOrEqualTo($this->today); $month->addMonth()) {
                if (! $schedule->isScheduled($month->format('Y-m')) || ! fake()->boolean($this->percent())) {
                    continue;
                }

                $at = $month->copy()->addDays(fake()->numberBetween(0, 20))->min($this->today);
                $outcome = fake()->boolean(85) ? VerificationOutcome::CONFORMING : VerificationOutcome::NONCONFORMING;
                $data['verifications'][$month->format('Y-m')] = $this->stamp($at) + [
                    'date' => $at->toDateString(),
                    'outcome' => $outcome->value,
                    'findings' => $outcome === VerificationOutcome::NONCONFORMING ? fake()->randomElement($findings) : null,
                    'document' => null,
                ];
            }

            $this->updateResult($result, $data, $at);
        }
    }

    private function riskControls(SisatActivity $activity): void
    {
        $measures = [
            ['Ruido en prensas (95 dB)', 'Encapsulado acústico de prensas', ControlHierarchy::ENGINEERING, 'Jefe de Mantenimiento'],
            ['Humos de soldadura', 'Extracción localizada en puestos de soldadura', ControlHierarchy::ENGINEERING, 'Supervisor de Planta'],
            ['Solvente con tolueno', 'Cambio a solvente base agua', ControlHierarchy::SUBSTITUTION, 'Coordinador de SST'],
            ['Levantamiento de sacos de 50 kg', 'Elevador de vacío para sacos', ControlHierarchy::ENGINEERING, 'Gerente de Operaciones'],
            ['Atropellamiento por montacargas', 'Rutas peatonales señalizadas y segregadas', ControlHierarchy::ADMINISTRATIVE, 'Coordinador de Despacho y Almacén'],
            ['Cortes en manipulación de láminas', 'Guantes anticorte nivel 5', ControlHierarchy::PPE, 'Técnico de Higiene y Seguridad'],
            ['Trabajo en altura en mantenimiento', 'Bajar equipos a nivel de piso', ControlHierarchy::ELIMINATION, 'Jefe de Mantenimiento'],
            ['Carga postural en digitación', 'Pausas activas y rotación de tareas', ControlHierarchy::ADMINISTRATIVE, 'Médico Ocupacional'],
            ['Exposición a polvo en molienda', 'Humectación del material y ventilación', ControlHierarchy::ENGINEERING, 'Supervisor de Planta'],
        ];

        foreach (fake()->randomElements($measures, fake()->numberBetween(4, count($measures))) as [$hazard, $measure, $hierarchy, $owner]) {
            $createdAt = $this->pastDate(11, 1);
            $reached = $this->reachedSteps(count(ControlMeasureState::cases()) - 1);
            $states = [ControlMeasureState::PLANNED->value => $this->stamp($createdAt)];
            $at = $createdAt;

            foreach (array_slice(ControlMeasureState::cases(), 1, $reached) as $state) {
                $at = $this->dateAfter($at, 10, 60);
                $states[$state->value] = $this->stamp($at);
            }

            $this->createResult($activity, [
                'measure' => [
                    'hazard' => $hazard,
                    'level' => fake()->randomElement(ControlRiskLevel::cases())->value,
                    'hierarchy' => $hierarchy->value,
                    'measure' => $measure,
                    'owner' => $owner,
                    'due' => $createdAt->copy()->addMonths(fake()->numberBetween(2, 10))->toDateString(),
                ],
                'state' => array_key_last($states),
                'states' => $states,
            ], $createdAt, $at);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Apoyo
    |--------------------------------------------------------------------------
    */

    private function createResult(SisatActivity $activity, array $data, Carbon $createdAt, ?Carbon $updatedAt = null): SisatResult
    {
        $result = new SisatResult(['company_id' => $this->company->id, 'sisat_activity_id' => $activity->id, 'data' => $data]);
        $result->created_at = $createdAt;
        $result->updated_at = $updatedAt ?? $createdAt;
        $result->save();

        return $result;
    }

    private function updateResult(SisatResult $result, array $data, Carbon $updatedAt): void
    {
        $result->data = $data;
        $result->updated_at = $updatedAt->max($result->created_at);
        $result->save();
    }

    /**
     * Saves a PDF as a document of the model, as store_document() does.
     *
     * @param  list<string>  $lines
     * @return array{filename: string, filepath: string, sha256: string}
     */
    private function attachDocument(Model $owner, string $filename, string $title, array $lines, Carbon $at, ?string $key = null): array
    {
        $content = $this->pdf($title, [
            ...$lines,
            '',
            "Empresa: {$this->company->name}",
            'Fecha: '.$at->toDateString(),
            'Folio: '.Str::upper(Str::random(10)),
        ]);
        $sha256 = hash('sha256', $content);
        $document = ['filename' => $filename, 'filepath' => "{$sha256}.pdf", 'sha256' => $sha256];

        storage()->put($document['filepath'], $content);

        $model = new Document([...$document, 'key' => $key]);
        $model->documentable()->associate($owner);
        $model->created_at = $at;
        $model->updated_at = $at;
        $model->save();

        return $document;
    }

    /**
     * @return array{at: string, user_id: int|null}
     */
    private function stamp(Carbon $at): array
    {
        return ['at' => $at->copy()->setTime(fake()->numberBetween(8, 17), fake()->numberBetween(0, 59))->toIso8601String(), 'user_id' => $this->userIds->isEmpty() ? null : $this->userIds->random()];
    }

    private function percent(): int
    {
        return (int) round($this->maturity * 100);
    }

    /**
     * How many steps of a flow a record reached: each one is reached with the
     * maturity of the company, if the previous was.
     */
    private function reachedSteps(int $steps): int
    {
        $reached = 0;

        while ($reached < $steps && fake()->boolean(min(97, $this->percent() + 8))) {
            $reached++;
        }

        return $reached;
    }

    /**
     * A day between some months ago and some months ago (or today).
     */
    private function pastDate(int $fromMonths, int $toMonths = 0): Carbon
    {
        return Carbon::instance(fake()->dateTimeBetween("-{$fromMonths} months", $toMonths > 0 ? "-{$toMonths} months" : 'now'))->startOfDay();
    }

    /**
     * Some days after the date, but never after today.
     */
    private function dateAfter(Carbon $date, int $minDays, int $maxDays): Carbon
    {
        return $date->copy()->addDays(fake()->numberBetween($minDays, $maxDays))->min($this->today->copy()->startOfDay())->max($date);
    }

    /**
     * Absences of the causes in the last year that already started.
     *
     * @param  list<AbsenceCause>  $causes
     * @return Collection<int, Absence>
     */
    private function absencesOf(array $causes): Collection
    {
        return $this->employees->flatMap->absence
            ->filter(fn (Absence $absence) => in_array($absence->cause, $causes, true)
                && $absence->starts_on->betweenIncluded($this->today->copy()->subYear(), $this->today))
            ->values();
    }

    /**
     * Events without an absence, of operational employees when there are.
     *
     * @return Collection<int, array{type: BackedEnum, employee: int, date: Carbon}>
     */
    private function incidents(int $count, BackedEnum $type): Collection
    {
        $operational = $this->employees->filter(fn (Employee $employee) => in_array($employee->workspace?->name, ['Operaciones y Logística', 'Seguridad y Salud en el Trabajo'], true));
        $pool = $operational->isNotEmpty() ? $operational : $this->employees;

        return collect(range(1, $count))->map(fn () => [
            'type' => $type,
            'employee' => $pool->random()->id,
            'date' => $this->pastDate(11),
        ]);
    }

    private function incidentDescription(string $type): string
    {
        return fake()->randomElement(match ($type) {
            WorkIncidentType::OCCUPATIONAL_DISEASE->value => [
                'Trabajador refiere dolor persistente en muñecas tras jornadas de digitación.',
                'Disminución auditiva detectada en la audiometría periódica.',
            ],
            WorkIncidentType::INCIDENT->value, AccidentInvestigationProcedureType::INCIDENT->value => [
                'Caída de una caja desde la estantería sin alcanzar a ningún trabajador.',
                'Derrame de solvente en el área de mezclas, contenido sin lesionados.',
                'Montacargas golpea un rack de almacenamiento al maniobrar.',
            ],
            AccidentInvestigationProcedureType::ACCIDENT_WITHOUT_LEAVE->value => [
                'Corte superficial en el dedo índice al manipular láminas; atendido en el dispensario.',
                'Contusión leve en el antebrazo al cerrar la compuerta de la máquina.',
            ],
            default => [
                'Caída al mismo nivel en el pasillo de bodega con piso húmedo.',
                'Golpe en la mano con la prensa durante el cambio de matriz.',
                'Sobreesfuerzo al levantar un saco de 50 kg sin ayuda mecánica.',
                'Atrapamiento del pie con un pallet durante la descarga.',
            ],
        });
    }

    /**
     * The longest absence by health of at least 15 days, if any.
     */
    private function longAbsence(Employee $employee): ?Absence
    {
        return $employee->absence
            ->filter(fn (Absence $absence) => in_array($absence->cause, [AbsenceCause::COMMON_ILLNESS, AbsenceCause::WORK_ACCIDENT, AbsenceCause::OCCUPATIONAL_DISEASE], true)
                && $absence->days() >= 15
                && $absence->starts_on->lessThanOrEqualTo($this->today))
            ->sortByDesc(fn (Absence $absence) => $absence->days())
            ->first();
    }

    /**
     * Option of the board for the current vulnerability of the employee.
     */
    private function vulnerabilityCondition(Employee $employee): ?string
    {
        return match ($employee->currentVulnerability?->vulnerabilityGroup?->slug) {
            'embarazo-lactancia' => $employee->id % 2 === 0 ? 'Embarazo' : 'Lactancia',
            'discapacidad' => 'Discapacidad',
            'enfermedad-catastrofica' => 'Enfermedad catastrófica',
            'adulto-mayor' => 'Adulto mayor',
            default => null,
        };
    }

    /**
     * Employees exposed to biological risks: operations and health staff.
     *
     * @return Collection<int, Employee>
     */
    private function exposedEmployees(): Collection
    {
        $exposed = $this->employees->filter(fn (Employee $employee) => in_array($employee->workspace?->name, ['Operaciones y Logística', 'Seguridad y Salud en el Trabajo'], true));

        return $exposed->isNotEmpty() ? $exposed : $this->employees->take(5);
    }

    /**
     * @param  list<string>  $options
     */
    private function closestOption(int $days, array $options): string
    {
        return collect($options)->sortBy(fn (string $option) => abs((int) $option - $days))->first();
    }

    /**
     * Workers invited to an activity of a program.
     */
    private function invitedFor(string $slug): int
    {
        $total = $this->employees->count();

        return max(1, match ($slug) {
            'drills-execution', 'public-health-programs', 'workplace-mental-health-program' => (int) round($total * fake()->randomFloat(2, 0.7, 1)),
            'specialized-epidemiological-monitoring', 'occupational-epidemiological-research' => (int) round($total * fake()->randomFloat(2, 0.15, 0.4)),
            default => min($total, fake()->numberBetween(8, 40)),
        });
    }

    /**
     * @return Collection<int, int>
     */
    private function applicableModuleIds(): Collection
    {
        return SisatModule::with('activities')->orderBy('id')->get()
            ->filter(fn (SisatModule $module) => ModuleChecker::activitiesForModule($this->company, $module)->isNotEmpty())
            ->pluck('id');
    }

    /**
     * @return Collection<int, int>
     */
    private function exposureGroupIds(): Collection
    {
        $activity = $this->activities->get('exposure-groups-identification');

        return $activity === null ? collect() : $activity->results()
            ->where('company_id', $this->company->id)
            ->pluck('id');
    }
}
