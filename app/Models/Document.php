<?php

namespace App\Models;

use App\Enums\EmployeeDocumentType;
use App\Http\Services\FemoService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property Company $company
 * @property array<string, mixed>|null $snapshot
 * @property string|null $key
 * @property string $filename
 * @property string $filepath
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'key', 'snapshot', 'filename', 'filepath'])]
class Document extends Model
{
    /**
     * Keys of the documents with health data: they need the
     * read.medical-documents permission.
     *
     * @return list<string>
     */
    public static function medicalKeys(): array
    {
        return [FemoService::EVALUATION_KEY, ...EmployeeDocumentType::medicalKeys()];
    }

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

    /**
     * Documents of the company that the user can open: the medical ones need
     * read.medical-documents. Documents without key are not medical: in SQL
     * "NULL NOT IN (...)" is not true. The evidence of a SISAT activity locked
     * for the user is not visible either, unless it has another owner.
     */
    #[Scope]
    protected function visibleIn(Builder $query, Company $company, User $user): void
    {
        $query->where('company_id', $company->id)
            ->unless(
                $user->can('read.medical-documents'),
                fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereNull('key')
                    ->orWhereNotIn('key', self::medicalKeys())),
            )
            ->where(fn (Builder $query) => $query
                ->whereDoesntHave('relationships')
                ->orWhereHas('relationships', fn (Builder $query) => $query
                    ->whereNot(fn (Builder $query) => $query
                        ->where('documentable_type', (new SisatResult)->getMorphClass())
                        ->whereIn('documentable_id', SisatResult::query()
                            ->whereIn('sisat_activity_id', SisatActivity::query()->lockedFor($user)->select('id'))
                            ->select('id')))
                    ->whereNot(fn (Builder $query) => $query
                        ->where('documentable_type', (new SisatActivity)->getMorphClass())
                        ->whereIn('documentable_id', SisatActivity::query()->lockedFor($user)->select('id')))));
    }

    /**
     * What the JSON of other records keeps to show and link the document.
     *
     * @return array{id: int, filename: string}
     */
    public function reference(): array
    {
        return ['id' => $this->id, 'filename' => $this->filename];
    }

    /**
     * Takes the document away from an owner. Its record is deleted when no
     * other owner is left; its file, never.
     */
    public function removeFrom(Model $owner): void
    {
        $this->relationships()->whereMorphedTo('documentable', $owner)->delete();

        if ($this->relationships()->doesntExist()) {
            $this->delete();
        }
    }

    /**
     * The date written on the document; without one, the day it was uploaded.
     */
    public function date(): Carbon
    {
        return isset($this->snapshot['date']) ? Carbon::parse($this->snapshot['date']) : $this->created_at;
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function relationships()
    {
        return $this->hasMany(DocumentRelationship::class);
    }
}
