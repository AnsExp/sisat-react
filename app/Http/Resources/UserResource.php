<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Credentials and two-factor secrets are never exposed.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     email: string,
     *     email_verified_at: string|null,
     *     two_factor_enabled: bool,
     *     is_super_admin: bool,
     *     company_roles?: list<array{company_id: int, roles: list<string>}>,
     *     roles: mixed,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'two_factor_enabled' => $this->two_factor_confirmed_at !== null,
            'is_super_admin' => $this->isSuperAdmin(),
            'company_roles' => $this->whenLoaded('companyRoles', fn (Collection $roles): array => $roles
                ->groupBy('pivot.'.config('permission.column_names.team_foreign_key'))
                ->map(fn (Collection $companyRoles, int|string $companyId): array => [
                    'company_id' => (int) $companyId,
                    'roles' => $companyRoles->pluck('name')->sort()->values()->all(),
                ])
                ->values()
                ->all()),
            'roles' => $this->whenLoaded('roles', fn (): array => $this->roles->pluck('name')->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
