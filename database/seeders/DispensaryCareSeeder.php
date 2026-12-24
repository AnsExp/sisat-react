<?php

namespace Database\Seeders;

use App\Enums\DispensaryCareDisposition as Disposition;
use App\Enums\DispensaryCareType as Type;
use App\Http\Services\DispensaryCareService;
use App\Models\Cie;
use App\Models\Company;
use App\Models\Employee;
use App\Models\MedicalKit;
use App\Models\MedicalKitMovement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Fictitious cares of the last twelve months for the demo, with medications
 * taken from the medical kit of each company. Companies that already have
 * several cares are left as they are.
 */
class DispensaryCareSeeder extends Seeder
{
    /** With this many cares a company does not need more. */
    private const ENOUGH_CARES = 10;

    /** ICD-10 code, type, reason, physical evaluation, medication (or null) and instructions. */
    private const CASES = [
        ['J00', Type::MORBIDITY, 'Congestión nasal y malestar desde ayer', 'Mucosa nasal congestiva, pulmones ventilados', 'Loratadina', 'Una tableta al día. Abundantes líquidos.'],
        ['J02.9', Type::MORBIDITY, 'Dolor de garganta al tragar', 'Orofaringe eritematosa, sin placas', 'Ibuprofeno', 'Una tableta cada 8 horas después de comer.'],
        ['J11.1', Type::MORBIDITY, 'Fiebre, dolor muscular y tos', 'Decaído, orofaringe congestiva', 'Paracetamol', 'Una tableta cada 8 horas. Reposo e hidratación.'],
        ['R51', Type::MORBIDITY, 'Dolor de cabeza durante la jornada', 'Sin signos de alarma neurológica', 'Paracetamol', 'Una tableta cada 8 horas si hay dolor.'],
        ['M54.5', Type::MORBIDITY, 'Dolor lumbar al levantar carga', 'Contractura paravertebral lumbar, sin irradiación', 'Ibuprofeno', 'Una tableta cada 8 horas. Evitar levantar peso.'],
        ['K29.7', Type::MORBIDITY, 'Ardor en la boca del estómago', 'Dolor leve a la palpación del epigastrio', 'Omeprazol', 'Una cápsula en ayunas. Evitar café e irritantes.'],
        ['A09', Type::MORBIDITY, 'Deposiciones líquidas desde la mañana', 'Mucosas semihúmedas, abdomen blando', 'Sales de rehidratación oral', 'Un sobre en un litro de agua, a sorbos.'],
        ['L23.9', Type::MORBIDITY, 'Picazón y enrojecimiento en los brazos', 'Placas eritematosas en ambos antebrazos', 'Loratadina', 'Una tableta al día. Evitar el contacto con el producto.'],
        ['M54.5', Type::FOLLOW_UP, 'Control por dolor lumbar', 'Movilidad conservada, dolor en disminución', null, 'Continuar con las pausas activas.'],
        ['T67.0', Type::EMERGENCY, 'Mareo por calor en el patio', 'Piel caliente, orientado', 'Sales de rehidratación oral', 'Un sobre en un litro de agua. Descansar a la sombra.'],
        ['S61.0', Type::WORK_ACCIDENT, 'Corte en un dedo con una herramienta', 'Herida superficial de 1 cm, sin sangrado activo', 'Paracetamol', 'Mantener la herida limpia y seca.'],
        ['T30.0', Type::WORK_ACCIDENT, 'Quemadura leve en la mano', 'Eritema sin ampollas', 'Sulfadiazina de plata', 'Aplicar una capa fina dos veces al día.'],
        ['S93.4', Type::WORK_ACCIDENT, 'Torcedura de tobillo al bajar una escalera', 'Edema leve, apoya con dolor', 'Ibuprofeno', 'Una tableta cada 8 horas. Hielo y pie en alto.'],
    ];

    /** Medications handed out by unit, not by several tablets. */
    private const SINGLE_UNIT = ['Sulfadiazina de plata'];

    public function run(DispensaryCareService $service): void
    {
        $cieIds = Cie::whereIn('code', array_column(self::CASES, 0))->pluck('id', 'code');
        $cases = array_values(array_filter(self::CASES, fn (array $case) => $cieIds->has($case[0])));

        if ($cases === []) {
            return;
        }

        // The day in Ecuador: the application runs in UTC, where it can already be tomorrow.
        $now = CarbonImmutable::now();
        $today = CarbonImmutable::parse($now->setTimezone('America/Guayaquil')->toDateString());

        try {
            Company::all()->each(function (Company $company) use ($service, $cases, $cieIds, $now, $today) {
                $employees = $company->employees()->working()->get();
                $cares = $employees->isEmpty() ? 0 : $company->employees()->withCount('dispensaryCares')->get()->sum('dispensary_cares_count');

                if ($employees->isNotEmpty() && $cares < self::ENOUGH_CARES) {
                    $this->seedCompany($service, $company, $employees, $cases, $cieIds, $now, $today);
                }
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @param  list<array{string, Type, string, string, string|null, string}>  $cases
     * @param  Collection<string, int>  $cieIds
     */
    private function seedCompany(DispensaryCareService $service, Company $company, Collection $employees, array $cases, Collection $cieIds, CarbonImmutable $now, CarbonImmutable $today): void
    {
        $lastMovement = MedicalKitMovement::whereIn('medical_kit_id', $company->medicalKits()->select('id'))->max('created_at');
        // The kardex goes in order: a care older than its last movement is written after it.
        $earliest = $lastMovement ? CarbonImmutable::parse($lastMovement) : $now->subYear();
        $days = collect(range(1, max(20, min(60, $employees->count()))))
            ->map(fn () => $today->subDays(fake()->numberBetween(0, 364)))
            ->sort();

        foreach ($days as $day) {
            $staff = $employees->filter(fn (Employee $employee) => $employee->hired_at === null || $employee->hired_at->lte($day));

            if ($staff->isEmpty()) {
                continue;
            }

            [$code, $type, $reason, $evaluation, $medication, $instructions] = fake()->randomElement($cases);
            $disposition = $this->disposition($type);

            Carbon::setTestNow($day->setTime(15, 0)->max($earliest)->min($now));

            $service->store($staff->random(), [
                'cie_id' => $cieIds[$code],
                'date' => $day->toDateString(),
                'type' => $type,
                'reason' => $reason,
                'evaluation_physical' => $evaluation,
                'instructions' => $instructions,
                'disposition' => $disposition,
                'next_date' => $disposition === Disposition::RETURN_TO_WORK ? null : $day->addDays(fake()->numberBetween(2, 7))->toDateString(),
            ], $this->vitalSigns($code), $this->medications($company, $medication));
        }
    }

    /** Most employees go back to work. */
    private function disposition(Type $type): Disposition
    {
        $isAccident = $type === Type::WORK_ACCIDENT;

        return match (true) {
            fake()->boolean($isAccident ? 40 : 75) => Disposition::RETURN_TO_WORK,
            fake()->boolean(50) => Disposition::RETURN_WITH_RESTRICTIONS,
            fake()->boolean(70) => Disposition::MEDICAL_REST,
            default => Disposition::REFERRED,
        };
    }

    /**
     * @return array<string, int|float|string>
     */
    private function vitalSigns(string $code): array
    {
        $hasFever = $code === 'J11.1';

        return [
            'temperature' => fake()->randomFloat(1, $hasFever ? 38 : 36.1, $hasFever ? 39 : 37),
            'blood_pressure' => fake()->numberBetween(105, 130).'/'.fake()->numberBetween(65, 84),
            'heart_rate' => fake()->numberBetween($hasFever ? 85 : 62, $hasFever ? 105 : 88),
            'respiratory_rate' => fake()->numberBetween(14, 20),
            'oxygen_saturation' => fake()->numberBetween(95, 99),
        ];
    }

    /**
     * What is handed out, never leaving the medication below its minimum.
     *
     * @return list<array{medical_kit_id: int, quantity: int}>
     */
    private function medications(Company $company, ?string $medication): array
    {
        if ($medication === null) {
            return [];
        }

        $quantity = in_array($medication, self::SINGLE_UNIT, true) ? 1 : fake()->numberBetween(2, 6);
        $kit = $company->medicalKits()->where('medication', $medication)->orderBy('id')->get()
            ->first(fn (MedicalKit $kit) => $kit->stock - $quantity >= $kit->min_stock);

        return $kit ? [['medical_kit_id' => $kit->id, 'quantity' => $quantity]] : [];
    }
}
