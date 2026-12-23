<?php

namespace Database\Seeders;

use App\Http\Services\MedicalKitService;
use App\Models\Company;
use App\Models\MedicalKit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo medications of each company, with the movements of the last three
 * months. Companies that already have medications are left as they are.
 */
class MedicalKitSeeder extends Seeder
{
    /** Medication, presentation, unit and minimum stock. */
    private const MEDICATIONS = [
        ['Paracetamol', '500 mg', 'Tableta', 50],
        ['Paracetamol', '1 g', 'Tableta', 30],
        ['Ibuprofeno', '400 mg', 'Tableta', 50],
        ['Diclofenaco', '75 mg / 3 ml', 'Ampolla', 10],
        ['Loratadina', '10 mg', 'Tableta', 20],
        ['Omeprazol', '20 mg', 'Cápsula', 30],
        ['Sales de rehidratación oral', '20,5 g', 'Sobre', 20],
        ['Suero fisiológico', '0,9 % 500 ml', 'Frasco', 5],
        ['Sulfadiazina de plata', '1 % 30 g', 'Tubo', 5],
        ['Alcohol antiséptico', '70 % 500 ml', 'Frasco', 4],
    ];

    public function run(MedicalKitService $service): void
    {
        $now = CarbonImmutable::now();

        try {
            Company::query()->whereDoesntHave('medicalKits')->get()
                ->each(fn (Company $company) => $this->seedCompany($service, $company, $now));
        } finally {
            Carbon::setTestNow();
        }
    }

    private function seedCompany(MedicalKitService $service, Company $company, CarbonImmutable $now): void
    {
        foreach (self::MEDICATIONS as [$medication, $presentation, $unit, $minStock]) {
            // The clock is moved so each movement gets its own date.
            Carbon::setTestNow($now->subDays(90));
            $kit = $service->store($company, [
                'medication' => $medication,
                'presentation' => $presentation,
                'unit' => $unit,
                'min_stock' => $minStock,
            ], $minStock * 4, null);

            foreach ([75, 60, 45, 30, 15, 5] as $daysAgo) {
                Carbon::setTestNow($now->subDays($daysAgo));
                $this->move($service, $kit, $daysAgo);
            }
        }
    }

    private function move(MedicalKitService $service, MedicalKit $kit, int $daysAgo): void
    {
        if ($daysAgo === 30 && fake()->boolean(60)) {
            $service->income($kit, $kit->min_stock * 2, 'Compra mensual', null);

            return;
        }

        if ($daysAgo === 15 && $kit->stock > 1 && fake()->boolean(30)) {
            $service->adjust($kit, $kit->stock - 1, 'Error de conteo en el inventario', null);

            return;
        }

        $quantity = min($kit->stock, fake()->numberBetween(1, $kit->min_stock));

        if ($quantity > 0) {
            $service->discharge($kit, $quantity, 'Entrega a trabajadores', null);
        }
    }
}
