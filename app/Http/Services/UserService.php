<?php

namespace App\Http\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserService
{
    /**
     * Creates a user with a verified email: a super admin registers it, so
     * it can sign in right away.
     */
    public function store(Request $request): User
    {
        return DB::transaction(function () use ($request) {
            $user = new User($request->only(['name', 'email', 'password']));
            $user->forceFill([
                'is_super_admin' => $request->boolean('is_super_admin'),
                'email_verified_at' => now(),
            ])->save();

            $this->syncCompanyRoles($user, $request);

            return $user;
        });
    }

    /**
     * Updates the user. An empty password keeps the current one; a new email
     * is taken as verified, since a super admin sets it.
     */
    public function update(Request $request, User $user): User
    {
        return DB::transaction(function () use ($request, $user) {
            $user->fill($request->only(['name', 'email']));

            if ($request->filled('password')) {
                $user->password = $request->input('password');
            }

            $user->forceFill(['is_super_admin' => $request->boolean('is_super_admin')]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = now();
            }

            $user->save();

            $this->syncCompanyRoles($user, $request);

            return $user;
        });
    }

    /**
     * Deletes the user with their roles in every company. A user cannot
     * delete their own account here (the profile settings do that).
     *
     * @throws ValidationException
     */
    public function destroy(User $user, User $actingUser): void
    {
        if ($user->is($actingUser)) {
            throw ValidationException::withMessages([
                'user' => 'No puedes eliminar tu propio usuario desde aquí.',
            ]);
        }

        DB::transaction(function () use ($user) {
            $this->removeCompanyRoles($user);

            $user->delete();
        });
    }

    /**
     * Replaces the roles of the user in every company with the ones sent. A
     * super admin already reaches every company, so it keeps no roles.
     */
    private function syncCompanyRoles(User $user, Request $request): void
    {
        $this->removeCompanyRoles($user);

        if ($user->isSuperAdmin()) {
            return;
        }

        $previousCompanyId = getPermissionsTeamId();

        try {
            foreach ($request->input('companies', []) as $assignment) {
                setPermissionsTeamId((int) $assignment['id']);
                $user->unsetRelation('roles');
                $user->assignRole(array_map(
                    fn (string $role): Role => Role::findOrCreate($role, 'web'),
                    array_unique($assignment['roles']),
                ));
            }
        } finally {
            setPermissionsTeamId($previousCompanyId);
            $user->unsetRelation('roles')->unsetRelation('companyRoles');
        }
    }

    /**
     * Removes the roles of the user in every company.
     */
    private function removeCompanyRoles(User $user): void
    {
        DB::table(config('permission.table_names.model_has_roles'))
            ->where('model_type', $user->getMorphClass())
            ->where(config('permission.column_names.model_morph_key'), $user->getKey())
            ->delete();
    }
}
