<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $level
 * @property string $code
 * @property string $title
 * @property string $definition
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'title', 'definition', 'level'])]
#[Table(name: 'ciuos')]
class Ciuo extends Model
{
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * All the occupations whose code or title contains the given text, by
     * code, for the employee form. An empty text returns none.
     *
     * @return Collection<int, Ciuo>
     */
    public static function search(string $term): Collection
    {
        if ($term === '') {
            return new Collection;
        }

        return self::query()
            ->where(fn ($query) => $query
                ->whereLike('code', "%{$term}%")
                ->orWhereLike('title', "%{$term}%"))
            ->orderBy('code')
            ->get();
    }
}
