<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambahkan permission baru untuk instalasi yang sudah berjalan:
 * - user-reset-password : admin dapat mereset kata sandi pengguna lain.
 * - analysis-reset      : admin dapat memulai sesi analisis baru.
 *
 * Seeder tetap menjadi sumber kebenaran; migration ini memastikan database
 * lama langsung memiliki permission tersebut tanpa perlu seed ulang manual.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $permissions = [
        'user-reset-password',
        'analysis-reset',
    ];

    public function up(): void
    {
        $now = now();

        foreach ($this->permissions as $name) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->attachToAdmin();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', $this->permissions)
            ->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('model_has_permissions')
            ->where('model_type', 'App\\Models\\User')
            ->whereIn('permission_id', $permissionIds)
            ->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function attachToAdmin(): void
    {
        $adminRoleId = DB::table('roles')
            ->where('name', 'Admin')
            ->where('guard_name', 'web')
            ->value('id');

        if ($adminRoleId === null) {
            return;
        }

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', $this->permissions)
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $adminRoleId,
            ]);
        }
    }
};
