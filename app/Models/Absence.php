<?php

namespace App\Models;

use App\Enums\AbsenceCause;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Days an employee did not work, from the first to the last one (both
 * included). The days lost are calendar days.
 *
 * @property int $id
 * @property int $employee_id
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property AbsenceCause $cause
 * @property string|null $diagnosis_code
 * @property string|null $notes
 * @property Employee $employee
 * @property Document[] $documents
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['starts_on', 'ends_on', 'cause', 'diagnosis_code', 'notes'])]
class Absence extends Model
{
    /**
     * Key of the documents of an absence (medical certificates, permits...).
     */
    public const DOCUMENT_KEY = 'absence_document';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'cause' => AbsenceCause::class,
        ];
    }

    /**
     * Absences with some day between both dates (both included).
     */
    #[Scope]
    protected function overlapping(Builder $query, string $from, string $to): void
    {
        $query->whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from);
    }

    /**
     * Calendar days of the absence, both ends included.
     */
    public function days(): int
    {
        return (int) $this->starts_on->diffInDays($this->ends_on) + 1;
    }

    /**
     * Calendar days of the absence between both dates (included); 0 when
     * it has no day there.
     */
    public function daysBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $start = $this->starts_on->max($from);
        $end = $this->ends_on->min($to);

        return $start->gt($end) ? 0 : (int) $start->diffInDays($end) + 1;
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function documents()
    {
        return $this->morphToMany(Document::class, 'documentable', 'document_relationships');
    }
}
