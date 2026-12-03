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

        if ($user->hasRole('super_admin')) {
            return true;
        }

        $ownerId = (int) config('owner_pulse.owner_user_id');

        return $ownerId > 0 && (int) $user->id === $ownerId;
    }
}
