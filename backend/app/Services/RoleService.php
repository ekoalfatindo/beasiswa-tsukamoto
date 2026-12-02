<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Support\Config;

class RoleService
{
    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data): Role {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($data['permissions'] ?? []);

            return $this->withUserCount($role->load('permissions'));
        });
    }

    public function update(Role $role, array $data): Role
    {
        $this->ensureNotProtected($role);

        return DB::transaction(function () use ($role, $data): Role {
            if (isset($data['name'])) {
                $role->update(['name' => $data['name']]);
            }

            $role->syncPermissions($data['permissions'] ?? []);

            return $this->withUserCount($role->load('permissions'));
        });
    }

    public function delete(Role $role): void
    {
        $this->ensureNotProtected($role);

        if ($this->userCount($role) > 0) {
            throw ValidationException::withMessages([
                'role' => ['Role masih digunakan oleh pengguna dan tidak dapat dihapus.'],
            ]);
        }

        $role->delete();
    }

    public function withUserCount(Role $role): Role
    {
        $role->setAttribute('users_count', $this->userCount($role));

        return $role;
    }

    public function userCount(Role $role): int
    {
        return DB::table(Config::modelHasRolesTable())
            ->where(app(PermissionRegistrar::class)->pivotRole, $role->getKey())
            ->count();
    }

    private function ensureNotProtected(Role $role): void
    {
        if (strcasecmp($role->name, 'Admin') === 0) {
            throw ValidationException::withMessages([
                'role' => ['Role Admin dilindungi dan tidak dapat diubah atau dihapus.'],
            ]);
        }
    }
}
