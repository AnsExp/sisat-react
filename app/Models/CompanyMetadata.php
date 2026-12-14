<?php

namespace App\Models;

use App\Casts\SerializedCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property Company $company
 * @property string $key
 * @property mixed $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'key', 'value'])]
class CompanyMetadata extends Model
{
    protected function casts()
    {
        return [
            'value' => SerializedCast::class,
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
