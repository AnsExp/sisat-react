<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\WorkAptitude;
use App\Http\Services\FemoService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $key
 * @property string $first_name
 * @property string|null $second_first_name
 * @property string $last_name
 * @property string|null $second_last_name
 * @property string $id_card
 * @property Carbon $birthday
 * @property Carbon|null $hired_at
 * @property string|null $phone
 * @property string|null $email
 * @property Gender|null $gender
 * @property Document[] $documents
 * @property WorkAptitude $work_aptitude Aptitude of the last FEMO evaluation; meaningless without one.
 * @property string|null $last_femo_at Date of the last FEMO evaluation, loaded by withLastFemo().
 * @property int $company_id
 * @property int $workspace_id
 * @property int $position_id
 * @property int $ciuo_id
 * @property Ciuo $ciuo
 * @property Company $company
 * @property Carbon|null $fired_at Day the employee was dismissed; null while they work in the company.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['key', 'first_name', 'second_first_name', 'last_name', 'second_last_name', 'id_card', 'birthday', 'hired_at', 'phone', 'email', 'gender', 'work_aptitude', 'company_id', 'workspace_id', 'position_id', 'ciuo_id', 'fired_at'])]
class Employee extends Model
{
    use SoftDeletes;

    /**
     * Every employee gets its key when created, wherever it comes from
     * (form, import, seeders), unless one is given.
     */
    protected static function booted(): void
    {
        static::creating(function (Employee $employee): void {
            $employee->key ??= static::generateKey();
        });
    }

    public function casts()
    {
        return [
            'gender' => Gender::class,
            'birthday' => 'datetime:Y-m-d',
            'hired_at' => 'date',
            'fired_at' => 'date',
            'work_aptitude' => WorkAptitude::class,
        ];
    }

    /**
     * The columns the employees list can be sorted by.
     *
     * @var list<string>
     */
    public const SORTABLE = ['name', 'id_card', 'age', 'created_at'];

    /**
     * A FEMO evaluation is current while it is less than a year old: from
     * this moment on, an older one is pending.
     */
    /**
     * Employees who work in the company today: not dismissed. Lists and
     * current metrics use it; dismissed employees keep their record and
     * history.
     */
    #[Scope]
    protected function working(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('fired_at'));
    }

    /**
     * Employees who worked in the company on some day from the date on,
     * for the metrics of a period: the ones working today and the ones
     * dismissed on that day or later.
     */
    #[Scope]
    protected function employedFrom(Builder $query, CarbonInterface $date): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull($query->qualifyColumn('fired_at'))
            ->orWhereDate($query->qualifyColumn('fired_at'), '>=', $date->toDateString()));
    }

    /**
     * Working or dismissed employees, as the list filter asks; working by
     * default.
     */
    #[Scope]
    protected function status(Builder $query, ?string $status): void
    {
        $status === 'dismissed'
            ? $query->whereNotNull($query->qualifyColumn('fired_at'))
            : $query->working();
    }

    /**
     * Default months ahead in which an up-to-date FEMO evaluation counts as
     * expiring (dashboard and list filter).
     */
    public const FEMO_EXPIRING_MONTHS = 2;

    /**
     * Most months ahead the list filter accepts for "expiring".
     */
    public const FEMO_EXPIRING_MAX_MONTHS = 12;

    public static function femoValidSince(): Carbon
    {
        return now()->subYear();
    }

    /**
     * Employees that never had a FEMO evaluation: it is pending, not
     * expired, since there is nothing to expire.
     */
    #[Scope]
    protected function femoPending(Builder $query): void
    {
        $query->whereDoesntHave('documents', self::femoEvaluations(...));
    }

    /**
     * Employees that had a FEMO evaluation, but the last one is a year old
     * or more.
     */
    #[Scope]
    protected function femoExpired(Builder $query): void
    {
        $query->whereHas('documents', self::femoEvaluations(...))
            ->whereNot(fn (Builder $query) => $query->femoEvaluatedAfter(self::femoValidSince()));
    }

    /**
     * Employees whose FEMO evaluation is up to date (less than a year old).
     */
    #[Scope]
    protected function femoUpToDate(Builder $query): void
    {
        $query->femoEvaluatedAfter(self::femoValidSince());
    }

    /**
     * Employees whose FEMO evaluation is up to date but expires within the
     * given months.
     */
    #[Scope]
    protected function femoExpiring(Builder $query, int $months): void
    {
        $query->femoEvaluatedAfter(self::femoValidSince())
            ->whereNot(fn (Builder $query) => $query->femoEvaluatedAfter(self::femoValidSince()->addMonths($months)));
    }

    /**
     * Employees with a FEMO evaluation after the date.
     */
    #[Scope]
    protected function femoEvaluatedAfter(Builder $query, Carbon $date): void
    {
        $query->whereHas('documents', fn (Builder $documents) => $documents
            ->tap(self::femoEvaluations(...))
            ->where('created_at', '>', $date));
    }

    /**
     * Adds last_femo_at: the date of the last FEMO evaluation, or null.
     */
    #[Scope]
    protected function withLastFemo(Builder $query): void
    {
        $query->withMax(['documents as last_femo_at' => self::femoEvaluations(...)], 'created_at');
    }

    /**
     * Loads last_femo_at on an employee already retrieved.
     */
    public function loadLastFemo(): static
    {
        return $this->loadMax(['documents as last_femo_at' => self::femoEvaluations(...)], 'created_at');
    }

    /**
     * Narrows the documents to the FEMO evaluations.
     */
    private static function femoEvaluations(Builder $documents): void
    {
        $documents->where('key', FemoService::EVALUATION_KEY);
    }

    /**
     * Employees whose names or id card contain every word of the term.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $words = preg_split('/\s+/', trim((string) $term), flags: PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $query->where(function (Builder $query) use ($word) {
                foreach (['first_name', 'second_first_name', 'last_name', 'second_last_name', 'id_card'] as $column) {
                    $query->orWhereLike($column, "%{$word}%");
                }
            });
        }
    }

    /**
     * Filters and sorts the employees with the values of the list filters.
     *
     * @param  array{
     *     search: string|null,
     *     workspace_id: int|null,
     *     position_id: int|null,
     *     gender: string|null,
     *     min_age: int|null,
     *     max_age: int|null,
     *     femo: string|null,
     *     femo_months?: int|null,
     *     sort: string,
     *     direction: string,
     * }  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query->search($filters['search'])->status($filters['status'] ?? null);

        $query
            ->when($filters['workspace_id'], fn (Builder $query, int $workspaceId) => $query->where('workspace_id', $workspaceId))
            ->when($filters['position_id'], fn (Builder $query, int $positionId) => $query->where('position_id', $positionId))
            ->when($filters['gender'], fn (Builder $query, string $gender) => $query->where('gender', $gender))
            ->when($filters['min_age'] !== null, fn (Builder $query) => $query->whereDate(
                'birthday', '<=', today()->subYears($filters['min_age'])
            ))
            ->when($filters['max_age'] !== null, fn (Builder $query) => $query->whereDate(
                'birthday', '>', today()->subYears($filters['max_age'] + 1)
            ))
            ->when($filters['femo'], fn (Builder $query, string $femo) => match ($femo) {
                'pending' => $query->femoPending(),
                'expired' => $query->femoExpired(),
                'expiring' => $query->femoExpiring($filters['femo_months'] ?? self::FEMO_EXPIRING_MONTHS),
                default => $query->femoUpToDate(),
            });

        $direction = $filters['direction'] === 'desc' ? 'desc' : 'asc';

        match ($filters['sort']) {
            'id_card' => $query->orderBy('id_card', $direction),
            'created_at' => $query->orderBy('created_at', $direction),
            // Being older means an earlier birthday, so the direction is inverted.
            'age' => $query->orderBy('birthday', $direction === 'asc' ? 'desc' : 'asc'),
            default => $query->orderBy('first_name', $direction)->orderBy('last_name', $direction),
        };

        $query->orderBy('id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function documents()
    {
        return $this->morphToMany(Document::class, 'documentable', 'document_relationships');
    }

    public function employeeVulnerability()
    {
        return $this->hasMany(EmployeeVulnerability::class);
    }

    /**
     * The vulnerability in force today, the most recent one when several
     * overlap.
     */
    public function currentVulnerability()
    {
        return $this->hasOne(EmployeeVulnerability::class)->ofMany(
            ['valid_from' => 'max', 'id' => 'max'],
            fn ($query) => $query->active(),
        );
    }

    public function ciuo()
    {
        return $this->belongsTo(Ciuo::class);
    }

    public function absence()
    {
        return $this->hasMany(Absence::class);
    }

    public function dispensaryCares()
    {
        return $this->hasMany(DispensaryCare::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class);
    }

    public function display_name(bool $lastnamesFirst = false)
    {
        if ($lastnamesFirst) {
            return "$this->last_name $this->second_last_name $this->first_name $this->second_first_name";
        }

        return "$this->first_name $this->second_first_name $this->last_name $this->second_last_name";
    }

    public static function generateKey()
    {
        return Str::of((string) Str::uuid())->replace(['-', '.'], '')->substr(0, 16)->lower()->toString();
    }
}
