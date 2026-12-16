<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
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

    public static function findBySlug(string $slug)
    {
        return self::where('slug', $slug)->first();
    }
}
