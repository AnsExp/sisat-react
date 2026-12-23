<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ciiu_id
 * @property Ciiu $ciiu
 * @property string $name
 * @property string $slug
 * @property string $ruc
 * @property string $address
 * @property string $email
 * @property Workspace[] $workspace
 * @property Employee[] $employees
 * @property SisatResult[] $sisatResults
 * @property-read array{filename: string, filepath: string, sha256: string}|null $logo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'ciiu_id', 'ruc', 'address', 'email'])]
class Company extends Model
{
    /** Metadata key where the logo is stored. */
    public const LOGO_KEY = 'logo';

    /** Metadata key where the legal representative is stored. */
    public const CEO_KEY = 'ceo';

    /**
     * Summary of workspaces
     *
     * @return HasMany<Workspace, Company>
     */
    public function workspaces()
    {
        return $this->hasMany(Workspace::class);
    }

    /**
     * Versions of the risk matrix of the company.
     *
     * @return HasMany<RiskMatrix, Company>
     */
    public function riskMatrices()
    {
        return $this->hasMany(RiskMatrix::class);
    }

    /**
     * Summary of employees
     *
     * @return HasMany<Employee, Company>
     */
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function ciiu()
    {
        return $this->belongsTo(Ciiu::class);
    }

    public function sisatResults()
    {
        return $this->hasMany(SisatResult::class);
    }

    public function holidays()
    {
        return $this->hasMany(Holiday::class);
    }

    public function trainings()
    {
        return $this->hasMany(Training::class);
    }

    public function medicalKits()
    {
        return $this->hasMany(MedicalKit::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function metadata()
    {
        return $this->hasMany(CompanyMetadata::class);
    }

    /**
     * Stored file of the logo used in the official documents, if any.
     *
     * @return Attribute<array{filename: string, filepath: string, sha256: string}|null, never>
     */
    protected function logo(): Attribute
    {
        return Attribute::get(fn () => $this->metadata()->where('key', self::LOGO_KEY)->first()?->value);
    }

    /**
     * Legal representative of the company, if registered. Uses the loaded
     * metadata when there is (see withCeo()), to avoid a query per company.
     *
     * @return Attribute<array{full_name: string, id_card: string, position: string, email: string|null, phone: string|null, appointed_at: string|null}|null, never>
     */
    protected function ceo(): Attribute
    {
        return Attribute::get(fn () => ($this->relationLoaded('metadata')
            ? $this->metadata->firstWhere('key', self::CEO_KEY)
            : $this->metadata()->where('key', self::CEO_KEY)->first()
        )?->value);
    }

    /**
     * Loads the metadata of the legal representative with the companies.
     */
    #[Scope]
    protected function withCeo(Builder $query): void
    {
        $query->with(['metadata' => fn ($metadata) => $metadata->where('key', self::CEO_KEY)]);
    }

    public static function findBySlug(string $slug)
    {
        return self::where('slug', $slug)->first();
    }
}
