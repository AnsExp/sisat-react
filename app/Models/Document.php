<?php

namespace App\Models;

use App\Http\Services\FemoService;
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
     * Keys of the documents with health data: they need the
     * read.medical-documents permission.
     */
    public const MEDICAL_KEYS = [FemoService::EVALUATION_KEY, Absence::DOCUMENT_KEY];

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
     * Documents that the user can open in the company: those of its
     * employees, absences and SISAT results, and the SISAT formats, which are
     * common to every company. The medical documents need
     * read.medical-documents.
     *
     * The same file can belong to several owners (the sha256 is not unique),
     * so the owner, and not the file, decides who can open it. Documents
     * without key are not medical: in SQL "NULL NOT IN (...)" is not true.
     */
    #[Scope]
    protected function visibleIn(Builder $query, Company $company, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereHasMorph(
                'documentable',
                [Employee::class, SisatResult::class, Training::class],
                fn (Builder $owner) => $owner->where('company_id', $company->id),
            )
            ->orWhereHasMorph(
                'documentable',
                [Absence::class],
                fn (Builder $absence) => $absence->whereHas(
                    'employee',
                    fn (Builder $employee) => $employee->where('company_id', $company->id),
                ),
            )
            ->orWhere('documentable_type', SisatActivity::class))
            ->unless(
                $user->can('read.medical-documents'),
                fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereNull('key')
                    ->orWhereNotIn('key', self::MEDICAL_KEYS)),
            );
    }

    public function documentable()
    {
        return $this->morphTo();
    }
}
