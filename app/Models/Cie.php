<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A diagnosis of the ICD-10 (CIE-10) catalog, with its code as the system
 * writes it (J06.9).
 *
 * @property int $id
 * @property string $code
 * @property string $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'description'])]
#[Table(name: 'cies')]
class Cie extends Model
{
    /**
     * Diagnoses where every word of the term starts the code (with or
     * without the dot) or appears in the description, ignoring accents and
     * case. The database narrows the candidates (its vowels match any
     * letter, so "colera" reaches "Cólera" on any database) and the exact
     * comparison is made here.
     *
     * @return Collection<int, self>
     */
    public static function search(string $term, int $limit = 20): Collection
    {
        $words = preg_split('/\s+/', self::normalize($term), flags: PREG_SPLIT_NO_EMPTY);

        if ($words === []) {
            return new Collection;
        }

        $query = self::query();

        foreach ($words as $word) {
            $query->where(fn ($query) => $query
                ->whereLike(DB::raw("replace(code, '.', '')"), str_replace('.', '', $word).'%')
                ->orWhereLike('description', '%'.preg_replace('/[aeiou]/', '_', $word).'%'));
        }

        return $query->orderBy('code')
            ->get()
            ->filter(function (self $cie) use ($words) {
                $code = self::normalize(str_replace('.', '', $cie->code));
                $description = self::normalize($cie->description);

                return collect($words)->every(fn (string $word) => str_starts_with($code, str_replace('.', '', $word))
                    || str_contains($description, $word));
            })
            ->take($limit)
            ->values();
    }

    /**
     * Lower case, without accents nor symbols, for comparing terms.
     */
    private static function normalize(string $text): string
    {
        return preg_replace('/[^a-z0-9.\s]/', '', Str::lower(Str::ascii($text)));
    }
}
