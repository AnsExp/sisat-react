<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $documentable_type
 * @property int $documentable_id
 * @property array<string, mixed>|null $snapshot
 * @property string|null $key
 * @property string $filename
 * @property string $filepath
 * @property string $sha256
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'snapshot', 'filename', 'filepath', 'sha256'])]
class Document extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }

    /**
     * Documents of the diagnosis that are current: uploaded a year ago or less.
     */
    #[Scope]
    protected function currentDiagnosis(Builder $query, string $key): void
    {
        $query->where('key', $key)->where('created_at', '>=', now()->subYear());
    }

    public function documentable()
    {
        return $this->morphTo();
    }
}
