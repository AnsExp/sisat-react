<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One version of the risk matrix of a company. Only the latest version of
 * the company is edited; the previous ones are kept as they were.
 *
 * @property int $id
 * @property int $company_id
 * @property string $version
 * @property Carbon $evaluated_on
 * @property Carbon|null $review_on
 * @property string|null $notes
 * @property Company $company
 * @property Hazard[] $hazards
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'version', 'evaluated_on', 'review_on', 'notes'])]
class RiskMatrix extends Model
{
    protected function casts(): array
    {
        return [
            'evaluated_on' => 'date',
            'review_on' => 'date',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function hazards()
    {
        return $this->hasMany(Hazard::class);
    }

    /**
     * The latest version of the matrix of the company: the last one
     * evaluated, and the last one created on the same day.
     */
    public static function latestOf(Company $company): ?self
    {
        return self::query()
            ->where('company_id', $company->id)
            ->orderByDesc('evaluated_on')
            ->orderByDesc('id')
            ->first();
    }

    public function isLatest(): bool
    {
        return self::latestOf($this->company)?->is($this) ?? false;
    }
}
