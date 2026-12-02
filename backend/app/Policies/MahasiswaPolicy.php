<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class MahasiswaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('mahasiswa-list');
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('mahasiswa-list');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('mahasiswa-create');
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('mahasiswa-edit');
    }

    public function delete(User $user): bool
    {
        return $user->hasPermissionTo('mahasiswa-delete');
    }
}
