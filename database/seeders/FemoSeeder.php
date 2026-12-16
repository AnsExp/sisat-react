<?php

namespace Database\Seeders;

use App\Enums\EvaluationType;
use App\Enums\WorkAptitude;
use App\Http\Services\FemoService;
use App\Models\Document;
use App\Models\Employee;
use Database\Seeders\Concerns\WritesSimplePdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * FEMO evaluations to present the employees list and the dashboard: every
 * employee gets, or not, a last evaluation (with its certificate) whose age
 * puts it in one of the states the system shows:
 * - without evaluation or older than a year: pending;
 * - between 10 and 12 months old: expiring in the next two months;
 * - younger: up to date.
 * The employee takes the aptitude of that evaluation.
 *
 * The PDF are small hand-made files (not the real form) so the seed stays
 * fast. Runs after CompanySeeder. The random numbers depend on the employee,
 * so every run gives the same evaluations; employees that already have one
 * are skipped.
 */
class FemoSeeder extends Seeder
{
    use WritesSimplePdf;

    /**
     * Share of the employees in each state, and the age range in days of
     * the last evaluation (null: without evaluation).
     *
     * @var list<array{weight: int, days: array{0: int, 1: int}|null}>
     */
    private const STATES = [
        ['weight' => 15, 'days' => null],
        ['weight' => 15, 'days' => [366, 900]],
        ['weight' => 15, 'days' => [305, 364]],
        ['weight' => 55, 'days' => [1, 300]],
    ];

    /**
     * Share of each aptitude among the evaluations.
     *
     * @var array<string, int>
     */
    private const APTITUDES = [
        WorkAptitude::FIT->value => 72,
        WorkAptitude::FIT_UNDER_OBSERVATION->value => 14,
        WorkAptitude::FIT_WITH_RESTRICTIONS->value => 11,
        WorkAptitude::UNFIT->value => 3,
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Employee::query()
            ->whereDoesntHave('documents', fn ($documents) => $documents->where('key', FemoService::EVALUATION_KEY))
            ->with('company')
            // By id: evaluating an employee takes it out of the query, so
            // pages by offset would skip employees.
            ->eachById(fn (Employee $employee) => $this->evaluate($employee));
    }

    /**
     * Gives the employee its last evaluation, if its state has one.
     */
    private function evaluate(Employee $employee): void
    {
        // A hash of the id: consecutive seeds would give similar first numbers.
        $random = new Randomizer(new Xoshiro256StarStar(hash('sha256', "femo-{$employee->id}", true)));
        $days = $this->pick($random, array_column(self::STATES, 'weight'), array_column(self::STATES, 'days'));

        if ($days === null) {
            return;
        }

        $attendedAt = today()
            ->subDays($random->getInt($days[0], $days[1]))
            ->setTime($random->getInt(8, 16), $random->getInt(0, 59));
        $aptitude = WorkAptitude::from($this->pick($random, array_values(self::APTITUDES), array_keys(self::APTITUDES)));
        $type = $employee->hire_date?->isSameDay($attendedAt) ? EvaluationType::INCOME : EvaluationType::NEWSPAPER;
        $snapshot = [
            'evaluation_type' => $type->value,
            'attended_at' => $attendedAt->toDateString(),
            'aptitude' => $aptitude->value,
        ];

        $this->attach($employee, FemoService::EVALUATION_KEY, 'evaluation', 'Evaluación médica ocupacional', $snapshot, $attendedAt, [
            "Tipo de evaluación: {$type->label()}",
            "Aptitud: {$aptitude->label()}",
        ]);
        $this->attach($employee, FemoService::CERTIFICATE_KEY, 'certification', 'Certificado de aptitud médica ocupacional', $snapshot, $attendedAt, [
            "Aptitud: {$aptitude->label()}",
        ]);

        $employee->update(['work_aptitude' => $aptitude]);
    }

    /**
     * Saves a PDF as a FEMO document of the employee, with the same names
     * FemoService gives them.
     *
     * @param  array<string, string>  $snapshot
     * @param  list<string>  $lines
     */
    private function attach(Employee $employee, string $key, string $prefix, string $title, array $snapshot, Carbon $at, array $lines): void
    {
        $content = $this->pdf($title, [
            "Empleado: {$employee->display_name()}",
            "Cédula: {$employee->id_card}",
            "Empresa: {$employee->company->name}",
            'Fecha de atención: '.$at->toDateString(),
            ...$lines,
            '',
            'Documento de ejemplo generado por el seeder.',
        ]);
        $sha256 = hash('sha256', $content);

        storage()->put("{$sha256}.pdf", $content);

        $document = new Document([
            'key' => $key,
            'snapshot' => $snapshot,
            'filename' => "{$prefix}-femo-{$employee->id_card}-{$at->toDateString()}.pdf",
            'filepath' => "{$sha256}.pdf",
            'sha256' => $sha256,
        ]);
        $document->documentable()->associate($employee);
        $document->created_at = $at;
        $document->updated_at = $at;
        $document->save();
    }

    /**
     * One of the values, with the chance of its weight.
     *
     * @template T
     *
     * @param  list<int>  $weights
     * @param  list<T>  $values
     * @return T
     */
    private function pick(Randomizer $random, array $weights, array $values): mixed
    {
        $roll = $random->getInt(1, array_sum($weights));

        foreach ($weights as $index => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return $values[$index];
            }
        }

        return end($values);
    }
}
