<?php

namespace App\Models;

use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $description
 * @property RiskLevel $level
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'description', 'level'])]
#[Table(name: 'ciius')]
class Ciiu extends Model
{
    protected function casts()
    {
        return [
            'level' => RiskLevel::class,
        ];
    }

    public static function findByCode(string $code)
    {
        return self::where('code', $code)->first();
    }

    /**
     * The first CIIU codes containing the given text, for the search of the
     * company form. An empty text returns none.
     *
     * @return Collection<int, Ciiu>
     */
    public static function searchByCode(string $code, int $limit = 20): Collection
    {
        if ($code === '') {
            return new Collection;
        }

        return self::query()->whereLike('code', "%{$code}%")->limit($limit)->get();
    }
}
