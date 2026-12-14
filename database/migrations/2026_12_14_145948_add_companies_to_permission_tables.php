<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles are assigned per company (Spatie "teams" with companies as teams):
 * the same user can have different roles in each company. The super admin
 * stops being a role and becomes a flag of the user, because a role always
 * belongs to one company.
 *
 * The role tables are created again with the company: the only assignment
 * they held, the super admin role, is moved to the new flag first.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('email');
        });

        DB::table('users')
            ->whereIn('id', $this->superAdminIds())
            ->update(['is_super_admin' => true]);

        $this->dropRoleTables();
        $this->createRoleTables(withCompanies: true);
        $this->forgetPermissionCache();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $superAdminIds = DB::table('users')->where('is_super_admin', true)->pluck('id');

        $this->dropRoleTables();
        $this->createRoleTables(withCompanies: false);

        if ($superAdminIds->isNotEmpty()) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'super_admin',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('model_has_roles')->insert($superAdminIds->map(fn (int $userId) => [
                'role_id' => $roleId,
                'model_type' => 'App\Models\User',
                'model_id' => $userId,
            ])->all());
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_super_admin');
        });

        $this->forgetPermissionCache();
    }

    /**
     * Ids of the users with the old super admin role.
     *
     * @return list<int>
     */
    private function superAdminIds(): array
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'super_admin')
            ->where('model_has_roles.model_type', 'App\Models\User')
            ->pluck('model_has_roles.model_id')
            ->all();
    }

    private function dropRoleTables(): void
    {
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
    }

    /**
     * The role tables of Spatie. With companies, a role without company is
     * common to all of them, and every assignment belongs to one company
     * (deleting the company deletes its assignments).
     */
    private function createRoleTables(bool $withCompanies): void
    {
        Schema::create('roles', function (Blueprint $table) use ($withCompanies) {
            $table->id();

            if ($withCompanies) {
                $table->unsignedBigInteger('company_id')->nullable();
                $table->index('company_id', 'roles_team_foreign_key_index');
            }

            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique($withCompanies ? ['company_id', 'name', 'guard_name'] : ['name', 'guard_name']);
        });

        foreach (['model_has_permissions' => 'permission_id', 'model_has_roles' => 'role_id'] as $tableName => $pivotKey) {
            Schema::create($tableName, function (Blueprint $table) use ($tableName, $pivotKey, $withCompanies) {
                $table->unsignedBigInteger($pivotKey);
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->index(['model_id', 'model_type'], "{$tableName}_model_id_model_type_index");

                $table->foreign($pivotKey)
                    ->references('id')
                    ->on($pivotKey === 'role_id' ? 'roles' : 'permissions')
                    ->cascadeOnDelete();

                $primaryName = $pivotKey === 'role_id'
                    ? 'model_has_roles_role_model_type_primary'
                    : 'model_has_permissions_permission_model_type_primary';

                if ($withCompanies) {
                    $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                    $table->primary(['company_id', $pivotKey, 'model_id', 'model_type'], $primaryName);
                } else {
                    $table->primary([$pivotKey, 'model_id', 'model_type'], $primaryName);
                }
            });
        }

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');

            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();

            $table->primary(['permission_id', 'role_id'], 'role_has_permissions_permission_id_role_id_primary');
        });
    }

    private function forgetPermissionCache(): void
    {
        app('cache')
            ->store(config('permission.cache.store') !== 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }
};
