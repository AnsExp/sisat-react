<?php

namespace Database\Seeders;

use App\Enums\Month;
use App\Enums\TrainingMode;
use App\Models\Company;
use App\Models\Training;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\WritesSimplePdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Training program of each company with employees: a few trainings last
 * year, most of them this year and the first ones of the next. Most of the
 * ones already due are executed, some with an attendance record as evidence.
 */
class TrainingSeeder extends Seeder
{
    use WritesSimplePdf;

    public function run(): void
    {
        $today = CarbonImmutable::today();

        Company::query()->withCount(['employees' => fn ($query) => $query->working()])->get()
            ->filter(fn (Company $company) => $company->employees_count > 0)
            ->each(fn (Company $company) => $this->seedCompany($company, $today));
    }

    private function seedCompany(Company $company, CarbonImmutable $today): void
    {
        $plan = [$today->year - 1 => fake()->numberBetween(2, 4), $today->year => fake()->numberBetween(4, 8), $today->year + 1 => fake()->numberBetween(1, 2)];

        foreach ($plan as $year => $count) {
            foreach (range(1, $count) as $_) {
                $month = fake()->numberBetween(1, $year > $today->year ? 4 : 12);
                $monthStart = CarbonImmutable::create($year, $month, 1);
                $training = $company->trainings()->create([
                    'activity' => fake()->randomElement(Training::SUGGESTIONS),
                    'year' => $year,
                    'month' => Month::fromNumber($month),
                    'called' => min($company->employees_count, fake()->numberBetween(8, 40)),
                ]);

                $isDue = $monthStart->lte($today);
                $executes = $isDue && fake()->boolean($year < $today->year ? 90 : 70);

                if ($executes) {
                    $this->execute($company, $training, $monthStart, $today);
                }
            }
        }
    }

    private function execute(Company $company, Training $training, CarbonImmutable $monthStart, CarbonImmutable $today): void
    {
        $date = $monthStart->addDays(fake()->numberBetween(0, $monthStart->daysInMonth - 1))->min($today);
        $participants = (int) round($training->called * fake()->randomFloat(2, 0.6, 1));
        $evaluated = (int) round($participants * fake()->randomFloat(2, 0.8, 1));

        $training->update([
            'executed_at' => $date,
            'mode' => fake()->randomElement(TrainingMode::cases()),
            'participants' => $participants,
            'evaluated' => $evaluated,
            'approved' => (int) round($evaluated * fake()->randomFloat(2, 0.75, 1)),
        ]);

        if (! fake()->boolean(40)) {
            return;
        }

        $content = $this->pdf($training->activity, [
            "Registro de asistencia: {$participants} de {$training->called} trabajadores.",
            'Fecha de ejecución: '.$date->toDateString(),
            '',
            "Empresa: {$company->name}",
        ]);
        $sha256 = hash('sha256', $content);
        storage()->put("{$sha256}.pdf", $content);

        $training->documents()->create([
            'filename' => 'Registro de asistencia - '.Str::slug($training->activity)."-{$training->id}.pdf",
            'filepath' => "{$sha256}.pdf",
            'sha256' => $sha256,
        ]);
    }
}
