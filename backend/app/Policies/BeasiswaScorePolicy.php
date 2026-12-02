<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class BeasiswaScorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('beasiswa-list');
    }

    public function recalculate(User $user): bool
    {
        return $user->hasPermissionTo('beasiswa-calculate');
    }
}
