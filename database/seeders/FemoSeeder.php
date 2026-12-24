<?php

namespace Database\Seeders;

use App\Enums\EvaluationType;
use App\Enums\WorkAptitude;
use App\Http\Services\FemoService;
use App\Models\Employee;
use Database\Seeders\Concerns\SharesSampleDocument;
use Illuminate\Database\Seeder;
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
 * Every document shares the sample PDF of its company (not the real form) so
 * the seed stays fast. Runs after CompanySeeder. The random numbers depend on the employee,
 * so every run gives the same evaluations; employees that already have one
 * are skipped.
 */
class FemoSeeder extends Seeder
{
    use SharesSampleDocument;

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
        $type = $employee->hired_at?->isSameDay($attendedAt) ? EvaluationType::INCOME : EvaluationType::NEWSPAPER;
        $snapshot = [
            'evaluation_type' => $type->value,
            'attended_at' => $attendedAt->toDateString(),
            'aptitude' => $aptitude->value,
        ];

        // The same names FemoService gives them.
        $name = "femo-{$employee->id_card}-{$attendedAt->toDateString()}.pdf";
        $this->attachDatedSample($employee, $employee->company, FemoService::EVALUATION_KEY, "evaluation-{$name}", $attendedAt, $snapshot);
        $this->attachDatedSample($employee, $employee->company, FemoService::CERTIFICATE_KEY, "certification-{$name}", $attendedAt, $snapshot);

        $employee->update(['work_aptitude' => $aptitude]);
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
