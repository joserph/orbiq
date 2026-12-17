
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MODEL HAS ROLES
        if (Schema::hasColumn('model_has_roles', 'user_id')) {
            Schema::table('model_has_roles', function (Blueprint $table) {
                $table->index('role_id', 'model_has_roles_role_temp_index');
            });

            Schema::table('model_has_roles', function (Blueprint $table) {
                $table->dropPrimary();
                $table->dropIndex('model_has_roles_team_foreign_key_index');
                $table->dropColumn('user_id');
            });

            Schema::table('model_has_roles', function (Blueprint $table) {
                $table->primary(
                    ['role_id', 'model_id', 'model_type'],
                    'model_has_roles_role_model_type_primary'
                );
                $table->dropIndex('model_has_roles_role_temp_index');
            });
        }

        // MODEL HAS PERMISSIONS
        if (Schema::hasColumn('model_has_permissions', 'user_id')) {
            Schema::table('model_has_permissions', function (Blueprint $table) {
                $table->index('permission_id', 'model_has_permissions_permission_temp_index');
            });

            Schema::table('model_has_permissions', function (Blueprint $table) {
                $table->dropPrimary();
                $table->dropIndex('model_has_permissions_team_foreign_key_index');
                $table->dropColumn('user_id');
            });

            Schema::table('model_has_permissions', function (Blueprint $table) {
                $table->primary(
                    ['permission_id', 'model_id', 'model_type'],
                    'model_has_permissions_permission_model_type_primary'
                );
                $table->dropIndex('model_has_permissions_permission_temp_index');
            });
        }

        // ROLES
        if (Schema::hasColumn('roles', 'user_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropUnique('roles_user_id_name_guard_name_unique');
                $table->dropIndex('roles_team_foreign_key_index');
                $table->dropColumn('user_id');
            });

            Schema::table('roles', function (Blueprint $table) {
                $table->unique(
                    ['name', 'guard_name'],
                    'roles_name_guard_name_unique'
                );
            });
        }

        app('cache')
            ->store(config('permission.cache.store') != 'default'
                ? config('permission.cache.store')
                : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La restauración de Teams requiere una migración manual.'
        );
    }
};
