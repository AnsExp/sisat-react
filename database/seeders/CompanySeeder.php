<?php

namespace Database\Seeders;

use App\Enums\AbsenceCause;
use App\Enums\Gender;
use App\Models\Absence;
use App\Models\Ciiu;
use App\Models\Ciuo;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\Position;
use App\Models\VulnerabilityGroup;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CompanySeeder extends Seeder
{
    /**
     * Catálogo de departamentos y puestos estándar por compañía.
     */
    private array $departments = [
        'Tecnología e Informática' => [
            'Líder Técnico',
            'Desarrollador Backend',
            'Desarrollador Frontend',
            'Administrador de Base de Datos',
            'Soporte Técnico',
        ],
        'Recursos Humanos' => [
            'Gerente de Talento Humano',
            'Especialista en Nómina y Compensaciones',
            'Reclutador / Selección',
            'Coordinador de Bienestar Laboral',
        ],
        'Administración y Finanzas' => [
            'Director Financiero',
            'Contador General',
            'Analista de Tesorería',
            'Auxiliar Contable',
        ],
        'Operaciones y Logística' => [
            'Gerente de Operaciones',
            'Coordinador de Despacho y Almacén',
            'Supervisor de Planta',
            'Analista de Inventario',
        ],
        'Ventas y Mercadeo' => [
            'Director Comercial',
            'Ejecutivo de Cuentas',
            'Especialista en Marketing Digital',
            'Asesor de Ventas',
        ],
        'Seguridad y Salud en el Trabajo' => [
            'Coordinador de Seguridad y Salud Ocupacional',
            'Técnico de Higiene y Seguridad',
            'Médico Ocupacional',
        ],
        'Legal y Cumplimiento' => [
            'Asesor Jurídico',
            'Oficial de Cumplimiento',
            'Auditor Interno',
        ],
    ];

    /**
     * Client companies that will use the system (references/empresas_clientes.xlsx,
     * 2026-12-18): name, RUC, main CIIU activity and address. Their staff is
     * still random until each company hands over its real data.
     *
     * @var list<array{name: string, ruc: string, ciiu: string, address: string|null}>
     */
    public const COMPANIES = [
        ['name' => 'YILPORT TERMINAL OPERATIONS (YILPORTECU) S.A.', 'ruc' => '0992982047001', 'ciiu' => 'H5222.00', 'address' => 'Av. Bolívar Madero Vargas S/N, Terminal Portuaria de Puerto Bolívar, Cdla. Puerto Bolívar, Machala, El Oro'],
        ['name' => 'CIDICSA S.A.', 'ruc' => '0992638672001', 'ciiu' => 'C1709.24', 'address' => 'Vía a Daule S/N, Edificio Soyoda, junto a Plapasa - Osram, Guayaquil, Guayas'],
        ['name' => 'INDUSTRIA DACAR CIA. LTDA.', 'ruc' => '0990271712001', 'ciiu' => 'C2720.02', 'address' => 'Calle Cobre, Solar 8 y Rosavín, Parque Industrial Pascuales, junto a Petrocomercial, Guayaquil, Guayas'],
        ['name' => 'ECUAPAR ECUATORIANA DE PARTES S.A.', 'ruc' => '0990389225001', 'ciiu' => 'C2432.01', 'address' => 'Honorato Vásquez (Km 10 Vía a Daule) N° 10 y Quinquelias, Parque Industrial Inmaconsa, diagonal a bodegas de Artefacta, Guayaquil, Guayas'],
        ['name' => 'PREDICTIVO Y MANTENIMIENTO INDUSTRIAL PMI S.A.', 'ruc' => '0992899115001', 'ciiu' => 'C2812.01', 'address' => 'Vía a Naranjito Km 2½, Lotización San Carlos, Cdla. Nuevo Milagro, junto a Complejo Turístico El Bosque, Milagro, Guayas'],
        ['name' => 'JW ASOCIADOS "JIWA" S.A.', 'ruc' => '0992644915001', 'ciiu' => 'G4669.12', 'address' => 'Km 12,5 Vía a Daule, Parque California 2, Bloque G, local G-29, diagonal a la estación de la Metrovía, Guayaquil, Guayas'],
        ['name' => 'SAFEGUARD-WORKS SOLUTIONS S.A.S.', 'ruc' => '0993398174001', 'ciiu' => 'M7020.03', 'address' => 'Av. Oscar Posada Alcívar N° 13, Coop. Vivienda Aguirre Abad, Mz 120, ref. Banco de Sangre SOLCA, Guayaquil, Guayas'],
        ['name' => 'INFEHOMAQ C.A.', 'ruc' => '0993075418001', 'ciiu' => 'G4610.05', 'address' => 'Calle S/N, junto a Plapasa, Guayaquil, Guayas'],
        ['name' => 'REDECOMEX S.A.', 'ruc' => '0992737514001', 'ciiu' => 'M7110.22', 'address' => 'Vía a Daule S/N, Edificio Soyoda, junto a Plapasa - Osram, Guayaquil, Guayas'],
        ['name' => 'MAQUINARIAS & GENERADORES XPRESS S.A. MAGXPRESS', 'ruc' => '0992731419001', 'ciiu' => 'G4663.21', 'address' => 'Vía a Daule S/N, Edificio Soyoda, junto a Plapasa - Osram, Guayaquil, Guayas'],
        ['name' => 'NADEU S.A.', 'ruc' => '0992633980001', 'ciiu' => 'G4653.01', 'address' => 'Vía a Daule S/N, Edificio Soyoda, junto a Plapasa - Osram, Guayaquil, Guayas'],
        ['name' => 'RECIPLASTICOS', 'ruc' => '0992513357001', 'ciiu' => 'E3830.01', 'address' => null],
        ['name' => 'IMPORPARIS S.A.', 'ruc' => '0992638125001', 'ciiu' => 'G4663.21', 'address' => 'Vía a Daule S/N, Edificio Soyoda, junto a Plapasa - Osram, Guayaquil, Guayas'],
    ];

    /**
     * Ejecuta las semillas en la base de datos.
     */
    public function run(): void
    {
        $genders = [Gender::MALE->value, Gender::FEMALE->value];
        $vulnerabilityGroups = VulnerabilityGroup::pluck('id', 'slug');

        foreach (self::COMPANIES as $data) {
            $employeesCount = rand(15, 150);

            $company = Company::updateOrCreate(['ruc' => $data['ruc']], [
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'address' => $data['address'],
                'ciiu_id' => Ciiu::where('code', $data['ciiu'])->value('id'),
            ]);

            if ($company->employees()->exists()) {
                continue;
            }

            $positionsIndex = [];
            foreach ($this->departments as $department => $positions) {
                $workspace = Workspace::create([
                    'name' => $department,
                    'company_id' => $company->id,
                ]);
                foreach ($positions as $position) {
                    $position = Position::create([
                        'name' => $position,
                        'workspace_id' => $workspace->id,
                    ]);
                    $positionsIndex[] = $position;
                }
            }
            $ciuoIds = Ciuo::where('level', 4)->pluck('id');
            for ($i = 0; $i < $employeesCount; $i++) {
                $gender = fake()->randomElement($genders);
                $currentPosition = fake()->randomElement($positionsIndex);
                $birthday = Carbon::instance(fake()->dateTimeBetween('1980-01-01', '2000-01-01'));
                $employee = Employee::create([
                    'key' => Employee::generateKey(),
                    'first_name' => fake()->firstName($gender),
                    'second_first_name' => fake()->optional()->firstName($gender),
                    'last_name' => fake()->lastName($gender),
                    'second_last_name' => fake()->optional()->lastName($gender),
                    'gender' => $gender,
                    'email' => fake()->email(),
                    'phone' => fake()->phoneNumber(),
                    'birthday' => $birthday->toDateString(),
                    'hired_at' => fake()->dateTimeBetween(max($birthday->copy()->addYears(18), Carbon::parse('2010-01-01')), 'now')->format('Y-m-d'),
                    'id_card' => fake()->numerify('##########'),
                    'position_id' => $currentPosition->id,
                    'workspace_id' => $currentPosition->workspace->id,
                    'company_id' => $currentPosition->workspace->company->id,
                    'ciuo_id' => $ciuoIds->random(),
                ]);

                $this->assignVulnerability($employee, $vulnerabilityGroups);
                $this->assignAbsences($employee);
            }
        }
    }

    /**
     * About one in ten employees belongs to a vulnerability group, chosen
     * among the ones that fit their gender and age. Pregnancy and
     * breastfeeding are temporary, so they have an end date; some of them
     * already ended, to have history.
     *
     * @param  Collection<string, int>  $groups  Ids by slug.
     */
    private function assignVulnerability(Employee $employee, Collection $groups): void
    {
        if ($groups->isEmpty() || fake()->boolean(90)) {
            return;
        }

        $age = $employee->birthday?->age;
        $eligible = collect(['discapacidad', 'enfermedad-catastrofica'])
            ->when($employee->gender === Gender::FEMALE && $age !== null && $age < 45, fn (Collection $slugs) => $slugs->push('embarazo-lactancia'))
            ->when($age !== null && $age >= 65, fn (Collection $slugs) => $slugs->push('adulto-mayor'))
            ->when($age !== null && $age < 18, fn (Collection $slugs) => $slugs->push('adolescente'))
            ->filter(fn (string $slug) => $groups->has($slug));

        if ($eligible->isEmpty()) {
            return;
        }

        $slug = $eligible->random();
        [$validFrom, $validTo] = match ($slug) {
            // Nine months of pregnancy or twelve of breastfeeding.
            'embarazo-lactancia' => $this->temporaryPeriod(months: fake()->randomElement([9, 12])),
            default => [Carbon::instance(fake()->dateTimeBetween('-5 years', '-1 month')), null],
        };

        EmployeeVulnerability::create([
            'employee_id' => $employee->id,
            'vulnerability_group_id' => $groups->get($slug),
            'valid_from' => $validFrom->toDateString(),
            'valid_to' => $validTo?->toDateString(),
            'notes' => fake()->optional(0.3)->sentence(),
        ]);
    }

    /**
     * CIE-10 codes of the medical absences, by cause.
     *
     * @var array<string, list<string>>
     */
    private array $absenceDiagnoses = [
        'common_illness' => ['J06.9', 'J11.1', 'A09', 'K52.9', 'M54.5', 'R51', 'N39.0', 'J02.9', 'K29.7', 'B34.9'],
        'work_accident' => ['S93.4', 'S61.0', 'S60.2', 'T14.0', 'S83.6', 'S13.4'],
        'occupational_disease' => ['M75.1', 'G56.0', 'M65.4', 'H83.3', 'J68.0'],
    ];

    /**
     * About a third of the employees have absences in the last year and a
     * half, one to four each, without sharing a day. Most are short
     * illnesses; accidents and occupational diseases last longer. Medical
     * absences usually come with a CIE-10 code. No documents are attached.
     */
    private function assignAbsences(Employee $employee): void
    {
        if (fake()->boolean(65)) {
            return;
        }

        $absences = collect(range(1, fake()->numberBetween(1, 4)))
            ->map(function () use ($employee) {
                $cause = $this->absenceCause($employee);
                $startsOn = Carbon::instance(fake()->dateTimeBetween('-18 months', '+2 weeks'))->startOfDay();

                return [
                    'cause' => $cause,
                    'starts_on' => $startsOn,
                    'ends_on' => $startsOn->copy()->addDays($this->absenceDays($cause, $employee) - 1),
                ];
            })
            ->sortBy('starts_on');

        $lastDay = null;

        foreach ($absences as $absence) {
            if ($lastDay !== null && $absence['starts_on']->lte($lastDay)) {
                continue;
            }

            $codes = $this->absenceDiagnoses[$absence['cause']->value] ?? [];

            Absence::create([
                'employee_id' => $employee->id,
                'starts_on' => $absence['starts_on']->toDateString(),
                'ends_on' => $absence['ends_on']->toDateString(),
                'cause' => $absence['cause'],
                'diagnosis_code' => $codes !== [] && fake()->boolean(80) ? fake()->randomElement($codes) : null,
                'notes' => fake()->optional(0.25)->sentence(),
            ]);

            $lastDay = $absence['ends_on'];
        }
    }

    /**
     * A cause weighted to look like a real company: mostly common illness.
     * Maternity or paternity only for employees under 50.
     */
    private function absenceCause(Employee $employee): AbsenceCause
    {
        $weights = [
            AbsenceCause::COMMON_ILLNESS->value => 50,
            AbsenceCause::UNJUSTIFIED->value => 10,
            AbsenceCause::PERSONAL_LEAVE->value => 14,
            AbsenceCause::DOMESTIC_CALAMITY->value => 8,
            AbsenceCause::WORK_ACCIDENT->value => 9,
            AbsenceCause::OCCUPATIONAL_DISEASE->value => 4,
            AbsenceCause::MATERNITY_PATERNITY->value => ($employee->birthday?->age ?? 99) < 50 ? 5 : 0,
        ];

        $pick = fake()->numberBetween(1, array_sum($weights));

        foreach ($weights as $cause => $weight) {
            $pick -= $weight;

            if ($pick <= 0) {
                return AbsenceCause::from($cause);
            }
        }

        return AbsenceCause::COMMON_ILLNESS;
    }

    /**
     * Calendar days of an absence of the cause. Maternity leave is 12 weeks
     * and paternity leave 10 days, as the Ecuadorian labour code says.
     */
    private function absenceDays(AbsenceCause $cause, Employee $employee): int
    {
        return match ($cause) {
            AbsenceCause::COMMON_ILLNESS => fake()->boolean(85) ? fake()->numberBetween(1, 3) : fake()->numberBetween(4, 15),
            AbsenceCause::WORK_ACCIDENT => fake()->numberBetween(1, 30),
            AbsenceCause::OCCUPATIONAL_DISEASE => fake()->numberBetween(3, 45),
            AbsenceCause::MATERNITY_PATERNITY => $employee->gender === Gender::FEMALE ? 84 : 10,
            AbsenceCause::PERSONAL_LEAVE => fake()->numberBetween(1, 2),
            AbsenceCause::DOMESTIC_CALAMITY => fake()->numberBetween(1, 3),
            AbsenceCause::UNJUSTIFIED => 1,
        };
    }

    /**
     * Start and end of a temporary condition: it started some time in the
     * last year and a half, so it may still be in force or already ended.
     *
     * @return array{Carbon, Carbon}
     */
    private function temporaryPeriod(int $months): array
    {
        $validFrom = Carbon::instance(fake()->dateTimeBetween('-18 months', '-1 week'));

        return [$validFrom, $validFrom->copy()->addMonths($months)];
    }
}
