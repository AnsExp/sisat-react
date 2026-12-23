<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A medication the company keeps, in one presentation (Paracetamol 500 mg).
 * Its stock only changes through movements (see MedicalKitService).
 *
 * @property int $id
 * @property int $company_id
 * @property string $medication
 * @property string $presentation
 * @property string $unit
 * @property int $min_stock
 * @property int $stock
 * @property Company $company
 * @property MedicalKitMovement[] $movements
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'medication', 'presentation', 'unit', 'min_stock', 'stock'])]
class MedicalKit extends Model
{
    protected function casts(): array
    {
        return [
            'min_stock' => 'integer',
            'stock' => 'integer',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function movements()
    {
        return $this->hasMany(MedicalKitMovement::class);
    }

    /**
     * Kits where every word appears in the medication or its presentation.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $words = preg_split('/\s+/', trim((string) $term), flags: PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $query->where(fn (Builder $query) => $query
                ->whereLike('medication', "%{$word}%")
                ->orWhereLike('presentation', "%{$word}%"));
        }
    }

    /**
     * Kits to restock: at their minimum or below, or empty.
     */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }
}
