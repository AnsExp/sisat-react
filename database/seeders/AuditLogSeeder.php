<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use App\Http\Services\FemoService;
use App\Models\Absence;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\Holiday;
use App\Models\Training;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Fictitious audit trail for the demo: the seeders write without a signed-in
 * user, so nothing is audited. Each company gets entries over the last weeks
 * made by its staff on its real records, each role on what it works with.
 * It only adds entries: it never deletes a real trail.
 */
class AuditLogSeeder extends Seeder
{
    private const ENTRIES_PER_COMPANY = 40;

    private const DAYS_BACK = 45;

    private const AGENTS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0',
    ];

    public function run(): void
    {
        $admin = User::where('is_super_admin', true)->first();

        foreach (Company::all() as $company) {
            $staff = $this->staffOf($company);
            $rows = [];

            for ($i = 0; $i < self::ENTRIES_PER_COMPANY; $i++) {
                $role = fake()->randomElement([CompanyRole::MANAGER, CompanyRole::MEDICAL, CompanyRole::MEDICAL, CompanyRole::MONITOR]);
                // The manager is read-only (D-048): the super admin does those writes.
                $user = $role === CompanyRole::MANAGER || fake()->boolean(10) ? $admin : ($staff[$role->value] ?? null);
                $entry = $user ? $this->entryFor($role, $company) : null;

                if ($entry !== null) {
                    $rows[] = $this->row($entry, $user, $company);
                }
            }

            usort($rows, fn (array $a, array $b) => $a['created_at'] <=> $b['created_at']);
            AuditLog::insert($rows);
        }
    }

    /**
     * One user of each role in the company.
     *
     * @return array<string, User>
     */
    private function staffOf(Company $company): array
    {
        $pivot = config('permission.table_names.model_has_roles');

        return DB::table($pivot)
            ->join('roles', 'roles.id', '=', "{$pivot}.role_id")
            ->where("{$pivot}.".config('permission.column_names.team_foreign_key'), $company->id)
            ->where("{$pivot}.model_type", (new User)->getMorphClass())
            ->get(['roles.name', 'model_id'])
            ->mapWithKeys(fn (object $row) => [$row->name => User::find($row->model_id)])
            ->all();
    }

    /**
     * A write the role would make, as [record, action, old, new]; null when
     * the company has no record of that kind.
     *
     * @return array{0: Model, 1: string, 2: array<string, mixed>|null, 3: array<string, mixed>|null}|null
     */
    private function entryFor(CompanyRole $role, Company $company): ?array
    {
        $makers = match ($role) {
            CompanyRole::MANAGER => [
                fn () => $this->updated($this->employee($company), fn (Employee $employee) => ['phone' => fake()->numerify('09########')]),
                fn () => $this->updated($this->employee($company), fn (Employee $employee) => ['email' => fake()->safeEmail()]),
                fn () => $this->created($this->employee($company)),
                fn () => $this->created(Holiday::where('company_id', $company->id)->inRandomOrder()->first()),
                fn () => $this->deletedHoliday($company),
            ],
            CompanyRole::MEDICAL => [
                fn () => $this->created($this->absence($company)),
                fn () => $this->updated($this->absence($company), fn (Absence $absence) => ['ends_on' => $absence->ends_on->copy()->subDays(fake()->numberBetween(1, 3))->toDateString()]),
                fn () => $this->created($this->femoDocument($company)),
                fn () => $this->created($this->femoDocument($company)),
                fn () => $this->created(EmployeeVulnerability::whereHas('employee', fn ($query) => $query->whereBelongsTo($company))->inRandomOrder()->first()),
                fn () => $this->updated($this->employee($company), fn (Employee $employee) => ['work_aptitude' => $employee->work_aptitude?->value === 'fit' ? 'fit_with_restrictions' : 'fit']),
            ],
            CompanyRole::MONITOR => [
                fn () => $this->created(Training::whereBelongsTo($company)->inRandomOrder()->first()),
                fn () => $this->updated(
                    Training::whereBelongsTo($company)->whereNotNull('executed_at')->inRandomOrder()->first(),
                    fn (Training $training) => ['executed_at' => null, 'participants' => 0, 'evaluated' => 0, 'approved' => 0, 'mode' => null],
                ),
            ],
        };

        return fake()->randomElement($makers)();
    }

    private function employee(Company $company): ?Employee
    {
        return Employee::whereBelongsTo($company)->inRandomOrder()->first();
    }

    private function absence(Company $company): ?Absence
    {
        return Absence::whereHas('employee', fn ($query) => $query->whereBelongsTo($company))->inRandomOrder()->first();
    }

    private function femoDocument(Company $company): ?Document
    {
        return Document::where('key', FemoService::EVALUATION_KEY)
            ->whereBelongsTo($company)
            ->inRandomOrder()
            ->first();
    }

    private function created(?Model $record): ?array
    {
        return $record ? [$record, 'created', null, $this->visible($record, $record->getAttributes())] : null;
    }

    /**
     * The record went from the given old values to the ones it has now.
     *
     * @param  Closure(Model): array<string, mixed>  $old
     */
    private function updated(?Model $record, Closure $old): ?array
    {
        if ($record === null) {
            return null;
        }

        $before = $old($record);

        return [$record, 'updated', $before, array_intersect_key($record->getAttributes(), $before)];
    }

    /** A company holiday that no longer exists. */
    private function deletedHoliday(Company $company): array
    {
        $holiday = new Holiday([
            'date' => today()->addDays(fake()->numberBetween(10, 90))->toDateString(),
            'name' => fake()->randomElement(['Jornada de integración', 'Aniversario de la empresa', 'Día del trabajador interno']),
            'company_id' => $company->id,
            'once' => true,
        ]);
        $holiday->id = (Holiday::max('id') ?? 0) + fake()->numberBetween(100, 999);

        return [$holiday, 'deleted', ['id' => $holiday->id, ...$holiday->getAttributes()], null];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function visible(Model $record, array $attributes): array
    {
        return array_diff_key($attributes, array_flip(['created_at', 'updated_at', ...$record->getHidden()]));
    }

    /**
     * @param  array{0: Model, 1: string, 2: array<string, mixed>|null, 3: array<string, mixed>|null}  $entry
     * @return array<string, mixed>
     */
    private function row(array $entry, User $user, Company $company): array
    {
        [$record, $action, $old, $new] = $entry;
        $at = Carbon::now()
            ->subDays(fake()->numberBetween(0, self::DAYS_BACK))
            ->setTime(fake()->numberBetween(8, 17), fake()->numberBetween(0, 59), fake()->numberBetween(0, 59));

        if ($at->isFuture()) {
            $at = now()->subMinutes(fake()->numberBetween(5, 120));
        }

        return [
            'user_id' => $user->id,
            'company_id' => $company->id,
            'table' => $record->getTable(),
            'record_id' => $record->getKey(),
            'action' => $action,
            'ip_address' => '192.168.1.'.(10 + $user->id % 200),
            'agent' => self::AGENTS[$user->id % count(self::AGENTS)],
            'old_data' => $old === null ? null : json_encode($old),
            'new_data' => $new === null ? null : json_encode($new),
            'created_at' => $at,
            'updated_at' => $at,
        ];
    }
}
