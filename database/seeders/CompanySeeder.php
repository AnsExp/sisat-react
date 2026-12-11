<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\RiskLevel;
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
     * Ejecuta las semillas en la base de datos.
     */
    public function run(): void
    {
        $genders = [Gender::MALE->value, Gender::FEMALE->value];
        $vulnerabilityGroups = VulnerabilityGroup::pluck('id', 'slug');

        foreach (RiskLevel::cases() as $riskLevel) {
            foreach ([rand(1, 24), rand(25, 49), rand(50, 99), rand(100, 199), rand(200, 350)] as $employeesCount) {
                $ciiuId = Ciiu::where('level', $riskLevel->value)->inRandomOrder()->value('id');

                $name = fake()->company();

                $company = Company::create(
                    [
                        'name' => $name,
                        'slug' => Str::slug($name),
                        'ruc' => fake()->numerify('###########'),
                        'address' => fake()->address(),
                        'email' => fake()->companyEmail(),
                        'ciiu_id' => $ciiuId,
                    ]
                );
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
                    $employee = Employee::create([
                        'first_name' => fake()->firstName($gender),
                        'second_first_name' => fake()->optional()->firstName($gender),
                        'last_name' => fake()->lastName($gender),
                        'second_last_name' => fake()->optional()->lastName($gender),
                        'gender' => $gender,
                        'email' => fake()->email(),
                        'phone' => fake()->phoneNumber(),
                        'birthday' => fake()->dateTimeBetween('1980-01-01', '2000-01-01')->format('Y-m-d'),
                        'id_card' => fake()->numerify('##########'),
                        'position_id' => $currentPosition->id,
                        'workspace_id' => $currentPosition->workspace->id,
                        'company_id' => $currentPosition->workspace->company->id,
                        'ciuo_id' => $ciuoIds->random(),
                    ]);

                    $this->assignVulnerability($employee, $vulnerabilityGroups);
                }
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
        $eligible = collect(['discapacidad', 'enfermedad-catastrofica', 'especialmente-sensible'])
            ->when($employee->gender === Gender::FEMALE && $age !== null && $age < 45, fn (Collection $slugs) => $slugs->push('embarazo', 'lactancia'))
            ->when($age !== null && $age >= 65, fn (Collection $slugs) => $slugs->push('adulto-mayor'))
            ->when($age !== null && $age < 18, fn (Collection $slugs) => $slugs->push('adolescente'))
            ->filter(fn (string $slug) => $groups->has($slug));

        if ($eligible->isEmpty()) {
            return;
        }

        $slug = $eligible->random();
        [$validFrom, $validTo] = match ($slug) {
            'embarazo' => $this->temporaryPeriod(months: 9),
            'lactancia' => $this->temporaryPeriod(months: 12),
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
