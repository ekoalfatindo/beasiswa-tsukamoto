<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('user-list');
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('user-list');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('user-create');
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('user-edit');
    }

    public function delete(User $user): bool
    {
        return $user->hasPermissionTo('user-delete');
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->hasPermissionTo('user-reset-password');
    }
}
