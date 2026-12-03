<?php

namespace App\Support\OwnerPulse;

use App\Models\User;

class OwnerPulseAccess
{
    public static function allows(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->hasRole('super_admin');
    }
}
