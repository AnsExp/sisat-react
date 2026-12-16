<?php

namespace Database\Seeders;

use App\Enums\ControlType;
use App\Enums\HazardConsequence;
use App\Enums\HazardRiskLevel;
use App\Enums\HazardStatus;
use App\Enums\HazardType;
use App\Enums\Probability;
use App\Enums\RiskLevel;
use App\Models\Company;
use App\Models\Hazard;
use App\Models\Position;
use App\Models\RiskMatrix;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Risk matrices to present the heat maps: each company gets hazards whose
 * probability and consequence follow the risk of its activity (CIIU), so a
 * low risk company is mostly green and a high risk one has orange and red
 * cells. Medium and high risk companies have a previous version, a year
 * older and with higher probabilities, to compare. The smallest low risk
 * company is left without a matrix, to show the empty page.
 *
 * Runs after CompanySeeder: it uses its areas and positions when they exist.
 * The random numbers depend on the company, so every run gives the same
 * matrices; companies that already have a matrix are skipped.
 */
class RiskMatrixSeeder extends Seeder
{
    /**
     * Hazards to choose from: area and position of CompanySeeder (null for
     * the whole company), process, type, factor, description, the usual
     * consequence and the controls.
     *
     * @var list<array{area: string|null, position: string|null, process: string, type: HazardType, factor: string, description: string, consequence: HazardConsequence, controls: list<array{0: ControlType, 1: string}>}>
     */
    private const CATALOG = [
        [
            'area' => 'Operaciones y Logística', 'position' => 'Coordinador de Despacho y Almacén', 'process' => 'Almacenamiento',
            'type' => HazardType::MECHANICAL, 'factor' => 'Caída de objetos almacenados',
            'description' => 'Cajas apiladas sobre el nivel de los hombros en estanterías sin anclaje.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Anclaje de estanterías y topes de carga'], [ControlType::ADMINISTRATIVE, 'Límite de altura de apilamiento señalizado']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Supervisor de Planta', 'process' => 'Producción',
            'type' => HazardType::MECHANICAL, 'factor' => 'Atrapamiento por partes móviles',
            'description' => 'Bandas transportadoras y rodillos sin guardas en la línea de empaque.',
            'consequence' => HazardConsequence::EXTREMELY_HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Guardas fijas y parada de emergencia'], [ControlType::ADMINISTRATIVE, 'Procedimiento de bloqueo y etiquetado']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Supervisor de Planta', 'process' => 'Producción',
            'type' => HazardType::PHYSICAL, 'factor' => 'Ruido',
            'description' => 'Exposición a ruido continuo de compresores y maquinaria durante la jornada.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Encerramiento acústico de compresores'], [ControlType::PPE, 'Protectores auditivos de copa']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Coordinador de Despacho y Almacén', 'process' => 'Despacho',
            'type' => HazardType::ERGONOMIC, 'factor' => 'Manipulación manual de cargas',
            'description' => 'Levantamiento de sacos de más de 25 kg desde el piso hasta el camión.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Montacargas manual y rampa de carga'], [ControlType::ADMINISTRATIVE, 'Capacitación en levantamiento seguro']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Analista de Inventario', 'process' => 'Almacenamiento',
            'type' => HazardType::MECHANICAL, 'factor' => 'Caída a distinto nivel',
            'description' => 'Uso de escaleras portátiles en mal estado para alcanzar el último nivel de estantería.',
            'consequence' => HazardConsequence::EXTREMELY_HARMFUL,
            'controls' => [[ControlType::SUBSTITUTION, 'Escaleras de plataforma con baranda'], [ControlType::ADMINISTRATIVE, 'Inspección mensual de escaleras']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Supervisor de Planta', 'process' => 'Limpieza y desinfección',
            'type' => HazardType::CHEMICAL, 'factor' => 'Contacto con sustancias corrosivas',
            'description' => 'Trasvase de hipoclorito y desengrasantes sin hojas de seguridad a la vista.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::SUBSTITUTION, 'Productos en dosificador cerrado'], [ControlType::PPE, 'Guantes de nitrilo y gafas de seguridad']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Supervisor de Planta', 'process' => 'Mantenimiento',
            'type' => HazardType::PHYSICAL, 'factor' => 'Contacto eléctrico indirecto',
            'description' => 'Tableros eléctricos sin señalización ni puesta a tierra verificada.',
            'consequence' => HazardConsequence::EXTREMELY_HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Puesta a tierra y disyuntores diferenciales'], [ControlType::ADMINISTRATIVE, 'Permiso de trabajo eléctrico']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Coordinador de Despacho y Almacén', 'process' => 'Despacho',
            'type' => HazardType::MECHANICAL, 'factor' => 'Atropellamiento por vehículos',
            'description' => 'Circulación de montacargas y peatones por el mismo pasillo de carga.',
            'consequence' => HazardConsequence::EXTREMELY_HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Separación física de vías peatonales'], [ControlType::ADMINISTRATIVE, 'Límite de velocidad y señalización']],
        ],
        [
            'area' => 'Operaciones y Logística', 'position' => 'Supervisor de Planta', 'process' => 'Producción',
            'type' => HazardType::PHYSICAL, 'factor' => 'Estrés térmico por calor',
            'description' => 'Temperatura sobre 32 °C cerca de hornos y calderos en las horas de la tarde.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Extracción y ventilación forzada'], [ControlType::ADMINISTRATIVE, 'Pausas de hidratación cada hora']],
        ],
        [
            'area' => 'Tecnología e Informática', 'position' => 'Desarrollador Backend', 'process' => 'Desarrollo de software',
            'type' => HazardType::ERGONOMIC, 'factor' => 'Uso de pantallas de visualización',
            'description' => 'Más de 6 horas diarias frente al computador con sillas sin regulación.',
            'consequence' => HazardConsequence::SLIGHTLY_HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Sillas ergonómicas y soportes de monitor'], [ControlType::ADMINISTRATIVE, 'Pausas activas']],
        ],
        [
            'area' => 'Tecnología e Informática', 'position' => 'Soporte Técnico', 'process' => 'Soporte a usuarios',
            'type' => HazardType::PHYSICAL, 'factor' => 'Contacto eléctrico directo',
            'description' => 'Manipulación de cableado y fuentes de poder con equipos energizados.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ADMINISTRATIVE, 'Desenergizar antes de intervenir'], [ControlType::PPE, 'Guantes dieléctricos']],
        ],
        [
            'area' => 'Tecnología e Informática', 'position' => 'Líder Técnico', 'process' => 'Desarrollo de software',
            'type' => HazardType::PSYCHOSOCIAL, 'factor' => 'Carga mental y plazos ajustados',
            'description' => 'Turnos de guardia fuera del horario y entregas con plazos cortos.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ADMINISTRATIVE, 'Rotación de guardias y planificación de entregas']],
        ],
        [
            'area' => 'Administración y Finanzas', 'position' => 'Auxiliar Contable', 'process' => 'Contabilidad',
            'type' => HazardType::ERGONOMIC, 'factor' => 'Movimientos repetitivos',
            'description' => 'Digitación continua de documentos durante el cierre mensual.',
            'consequence' => HazardConsequence::SLIGHTLY_HARMFUL,
            'controls' => [[ControlType::ADMINISTRATIVE, 'Pausas activas y rotación de tareas']],
        ],
        [
            'area' => 'Administración y Finanzas', 'position' => null, 'process' => 'Gestión administrativa',
            'type' => HazardType::PHYSICAL, 'factor' => 'Iluminación deficiente',
            'description' => 'Puestos con menos de 300 lux medidos en la última evaluación.',
            'consequence' => HazardConsequence::SLIGHTLY_HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Cambio a luminarias LED']],
        ],
        [
            'area' => 'Ventas y Mercadeo', 'position' => 'Asesor de Ventas', 'process' => 'Visitas a clientes',
            'type' => HazardType::MECHANICAL, 'factor' => 'Accidente de tránsito',
            'description' => 'Desplazamientos diarios en moto o auto propio a visitar clientes.',
            'consequence' => HazardConsequence::EXTREMELY_HARMFUL,
            'controls' => [[ControlType::ADMINISTRATIVE, 'Curso de manejo defensivo y planificación de rutas'], [ControlType::PPE, 'Casco certificado y chaleco reflectivo']],
        ],
        [
            'area' => 'Ventas y Mercadeo', 'position' => 'Ejecutivo de Cuentas', 'process' => 'Atención al cliente',
            'type' => HazardType::PSYCHOSOCIAL, 'factor' => 'Trato con clientes difíciles',
            'description' => 'Reclamos y presión por el cumplimiento de metas comerciales mensuales.',
            'consequence' => HazardConsequence::SLIGHTLY_HARMFUL,
            'controls' => [[ControlType::ADMINISTRATIVE, 'Protocolo de atención y apoyo psicológico']],
        ],
        [
            'area' => 'Seguridad y Salud en el Trabajo', 'position' => 'Médico Ocupacional', 'process' => 'Atención médica',
            'type' => HazardType::BIOLOGICAL, 'factor' => 'Exposición a agentes biológicos',
            'description' => 'Atención de trabajadores enfermos y manejo de material cortopunzante.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ADMINISTRATIVE, 'Esquema de vacunación y manejo de desechos'], [ControlType::PPE, 'Guantes y mascarilla']],
        ],
        [
            'area' => 'Recursos Humanos', 'position' => 'Coordinador de Bienestar Laboral', 'process' => 'Gestión del talento humano',
            'type' => HazardType::PSYCHOSOCIAL, 'factor' => 'Acoso laboral',
            'description' => 'Denuncias informales de malos tratos en áreas operativas sin canal formal.',
            'consequence' => HazardConsequence::HARMFUL,
            'controls' => [[ControlType::ADMINISTRATIVE, 'Política y canal confidencial de denuncias']],
        ],
        [
            'area' => null, 'position' => null, 'process' => 'Emergencias',
            'type' => HazardType::PHYSICAL, 'factor' => 'Incendio',
            'description' => 'Material combustible acumulado y extintores con la recarga vencida.',
            'consequence' => HazardConsequence::EXTREMELY_HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Detectores de humo y extintores recargados'], [ControlType::ADMINISTRATIVE, 'Orden y limpieza, simulacros']],
        ],
        [
            'area' => null, 'position' => null, 'process' => 'Instalaciones',
            'type' => HazardType::MECHANICAL, 'factor' => 'Caída al mismo nivel',
            'description' => 'Pisos mojados y cables sueltos en pasillos de circulación.',
            'consequence' => HazardConsequence::SLIGHTLY_HARMFUL,
            'controls' => [[ControlType::ENGINEERING, 'Canaletas para cables y piso antideslizante'], [ControlType::ADMINISTRATIVE, 'Señalización de piso mojado']],
        ],
    ];

    /**
     * By risk of the activity: how many hazards, the weights of each
     * probability (low, medium, high) and of moving the usual consequence
     * one step down, keeping it or one step up.
     *
     * @var array<string, array{hazards: array{0: int, 1: int}, probability: array{0: int, 1: int, 2: int}, shift: array{0: int, 1: int, 2: int}}>
     */
    private const PROFILES = [
        'low' => ['hazards' => [7, 9], 'probability' => [6, 3, 1], 'shift' => [5, 4, 1]],
        'medium' => ['hazards' => [10, 13], 'probability' => [3, 5, 2], 'shift' => [2, 6, 2]],
        'high' => ['hazards' => [13, 17], 'probability' => [1, 4, 5], 'shift' => [1, 5, 4]],
    ];

    private const RESPONSIBLES = ['Jefe de planta', 'Técnico de seguridad', 'Gerente general', 'Jefe de talento humano'];

    private Randomizer $random;

    public function run(): void
    {
        $companies = Company::query()
            ->with('ciiu')
            ->withCount('employees')
            ->whereDoesntHave('riskMatrices')
            ->orderBy('id')
            ->get();

        $emptyCompany = $companies
            ->filter(fn (Company $company) => $this->riskOf($company) === RiskLevel::LOW)
            ->sortBy('employees_count')
            ->first();

        foreach ($companies as $company) {
            if ($emptyCompany?->is($company)) {
                continue;
            }

            $this->random = new Randomizer(new Mt19937($company->id));
            $this->seedCompany($company);
        }
    }

    private function riskOf(Company $company): RiskLevel
    {
        return $company->ciiu?->level ?? RiskLevel::MEDIUM;
    }

    private function seedCompany(Company $company): void
    {
        $profile = self::PROFILES[$this->riskOf($company)->value];
        $today = Carbon::today();
        $hazards = $this->pickHazards($company, $profile);

        // Medium and high risk: the evaluation of last year, before the controls.
        if ($this->riskOf($company) !== RiskLevel::LOW) {
            $previous = $company->riskMatrices()->create([
                'version' => '1.0',
                'evaluated_on' => $today->copy()->subYear()->subMonths(2),
                'review_on' => $today->copy()->subMonths(2),
                'notes' => 'Evaluación inicial de riesgos.',
            ]);

            foreach ($hazards as $hazard) {
                $this->createHazard($previous, [
                    ...$hazard,
                    'probability' => Probability::cases()[min(2, $this->indexOf($hazard['probability']) + 1)],
                    'status' => HazardStatus::PENDING,
                ], $today->copy()->subMonths(6));
            }
        }

        $current = $company->riskMatrices()->create([
            'version' => $this->riskOf($company) === RiskLevel::LOW ? '1.0' : '2.0',
            'evaluated_on' => $today->copy()->subMonths(2),
            'review_on' => $today->copy()->addMonths(10),
            'notes' => $this->riskOf($company) === RiskLevel::LOW
                ? 'Evaluación inicial de riesgos.'
                : 'Reevaluación anual después de implementar los controles de la versión 1.0.',
        ]);

        foreach ($hazards as $hazard) {
            $this->createHazard($current, $hazard, $today->copy()->addMonths(3));
        }
    }

    /**
     * Hazards of the catalog for the company, with their place in its areas
     * and the probability and consequence of its profile.
     *
     * @param  array{hazards: array{0: int, 1: int}, probability: array{0: int, 1: int, 2: int}, shift: array{0: int, 1: int, 2: int}}  $profile
     * @return list<array<string, mixed>>
     */
    private function pickHazards(Company $company, array $profile): array
    {
        $workspaces = $company->workspaces()->with('positions')->get()->keyBy('name');
        $count = min(count(self::CATALOG), $this->random->getInt(...$profile['hazards']));
        $keys = $this->random->pickArrayKeys(self::CATALOG, $count);

        return array_map(function (int $key) use ($company, $workspaces, $profile) {
            $entry = self::CATALOG[$key];
            /** @var Workspace|null $workspace */
            $workspace = $entry['area'] ? $workspaces->get($entry['area']) : null;
            /** @var Position|null $position */
            $position = $workspace?->positions->firstWhere('name', $entry['position']);
            $consequence = $this->indexOf($entry['consequence']) + $this->weighted($profile['shift']) - 1;

            return [
                'workspace_id' => $workspace?->id,
                'position_id' => $position?->id,
                'process' => $entry['process'],
                'hazard_type' => $entry['type'],
                'risk_factor' => $entry['factor'],
                'description' => $entry['description'],
                'exposed_workers' => $this->exposedWorkers($company, $workspace, $position),
                'probability' => Probability::cases()[$this->weighted($profile['probability'])],
                'consequence' => HazardConsequence::cases()[max(0, min(2, $consequence))],
                'controls' => array_map(
                    fn (array $control) => ['type' => $control[0]->value, 'description' => $control[1]],
                    $entry['controls'],
                ),
                'responsible' => self::RESPONSIBLES[$this->random->getInt(0, count(self::RESPONSIBLES) - 1)],
            ];
        }, $keys);
    }

    /**
     * Employees of the position, of the area or of the whole company; at
     * least one, as the form requires.
     */
    private function exposedWorkers(Company $company, ?Workspace $workspace, ?Position $position): int
    {
        $count = match (true) {
            $position !== null => $position->employees()->count(),
            $workspace !== null => $workspace->employees()->count(),
            default => $company->employees_count,
        };

        return max(1, $count);
    }

    /**
     * Saves the hazard with its level and a follow-up that matches it: the
     * low levels are controlled; the high ones are pending or in progress,
     * with a target date.
     *
     * @param  array<string, mixed>  $hazard
     */
    private function createHazard(RiskMatrix $matrix, array $hazard, Carbon $targetBase): void
    {
        $level = HazardRiskLevel::assess($hazard['probability'], $hazard['consequence']);
        $status = $hazard['status'] ?? match ($level) {
            HazardRiskLevel::TRIVIAL, HazardRiskLevel::TOLERABLE => HazardStatus::CONTROLLED,
            HazardRiskLevel::MODERATE => [HazardStatus::CONTROLLED, HazardStatus::IN_PROGRESS][$this->random->getInt(0, 1)],
            default => [HazardStatus::PENDING, HazardStatus::IN_PROGRESS][$this->random->getInt(0, 1)],
        };
        unset($hazard['status']);

        // The level is set here too: DatabaseSeeder runs without model events.
        (new Hazard)->forceFill([
            ...$hazard,
            'risk_matrix_id' => $matrix->id,
            'risk_level' => $level,
            'status' => $status,
            'target_date' => $status === HazardStatus::CONTROLLED ? null : $targetBase->copy()->addDays($this->random->getInt(0, 90)),
        ])->save();
    }

    /**
     * Index of a list of weights, chosen with those weights.
     *
     * @param  list<int>  $weights
     */
    private function weighted(array $weights): int
    {
        $roll = $this->random->getInt(1, array_sum($weights));

        foreach ($weights as $index => $weight) {
            if (($roll -= $weight) <= 0) {
                return $index;
            }
        }

        return array_key_last($weights);
    }

    private function indexOf(Probability|HazardConsequence $case): int
    {
        return (int) array_search($case, $case::cases(), true);
    }
}
