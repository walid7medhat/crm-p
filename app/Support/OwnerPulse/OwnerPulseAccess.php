<?php

namespace App\Support\OwnerPulse;

use App\Models\User;

/**
 * Who may open Activity Update, and which leads they see in it:
 *  - super_admin and the owner user (config owner_pulse.owner_user_id, #30): every branch.
 *  - BRANCH_PERMISSION (e.g. the Dubai admin, a branch admin): leads of their own branch only
 *    (responsible person inside User::getBranchUserIds()).
 */
class OwnerPulseAccess
{
    public const BRANCH_PERMISSION = 'view-branch-activity-update';

    public static function allows(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return self::seesAllBranches($user) || self::branchUserIds($user) !== null;
    }

    public static function seesAllBranches(User $user): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        $ownerId = (int) config('owner_pulse.owner_user_id');

        return $ownerId > 0 && (int) $user->id === $ownerId;
    }

    /**
     * Responsible-person ids whose leads this user sees. null = every lead
     * (all branches) or no access — check allows()/seesAllBranches() first.
     *
     * @return list<int>|null
     */
    public static function branchUserIds(User $user): ?array
    {
        if (self::seesAllBranches($user)) {
            return null;
        }
        // checkPermissionTo: false instead of throwing when the permission row is missing.
        if (! $user->checkPermissionTo(self::BRANCH_PERMISSION) || ! $user->getBranchNode()) {
            return null;
        }

        return array_values(array_unique(array_map('intval', $user->getBranchUserIds())));
    }
}
