<?php

namespace App\Models;

use App\Enums\CompanyRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $professional_code MSP professional code, printed on the FEMO.
 * @property bool $is_super_admin
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'professional_code', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * Default values of a new user, before it is read again from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_super_admin' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_super_admin' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Roles of the user in every company, with the company in the pivot.
     * Unlike roles(), it is not limited to the current company.
     */
    public function companyRoles(): MorphToMany
    {
        return $this->morphToMany(
            config('permission.models.role'),
            'model',
            config('permission.table_names.model_has_roles'),
            config('permission.column_names.model_morph_key'),
            'role_id',
        )->withPivot(config('permission.column_names.team_foreign_key'));
    }

    /**
     * Whether the user has the role in the given company. Unlike hasRole(),
     * which only sees the current company, it works for any company.
     */
    public function hasRoleInCompany(string|CompanyRole $role, Company $company): bool
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');

        return DB::table($tableNames['model_has_roles'])
            ->join($tableNames['roles'], "{$tableNames['roles']}.id", '=', "{$tableNames['model_has_roles']}.role_id")
            ->where("{$tableNames['model_has_roles']}.model_type", $this->getMorphClass())
            ->where("{$tableNames['model_has_roles']}.{$columnNames['model_morph_key']}", $this->getKey())
            ->where("{$tableNames['model_has_roles']}.{$columnNames['team_foreign_key']}", $company->getKey())
            ->where("{$tableNames['roles']}.name", $role instanceof CompanyRole ? $role->value : $role)
            ->exists();
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Whether the user is a super admin: a global role with access to every
     * company.
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin;
    }

    /**
     * Whether the user is a manager of the given company.
     */
    public function isManager(Company $company): bool
    {
        return $this->hasRoleInCompany(CompanyRole::MANAGER, $company);
    }

    /**
     * Whether the user is a monitor of the given company.
     */
    public function isMonitor(Company $company): bool
    {
        return $this->hasRoleInCompany(CompanyRole::MONITOR, $company);
    }

    /**
     * Whether the user is a medical professional of the given company.
     */
    public function isMedical(Company $company): bool
    {
        return $this->hasRoleInCompany(CompanyRole::MEDICAL, $company);
    }
}
