<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * receive-deal-converted-alert: user gets the "New Lead Converted!" alert, but ONLY
 * for leads whose responsible agent is in the user's own branch (User::getBranchNode()).
 * The all-branch recipients stay in DEAL_CONVERTED_ALERT_USER_IDS. Not given to any
 * role here — assign it to a role or directly to a user from the permissions screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::firstOrCreate(['name' => 'receive-deal-converted-alert', 'guard_name' => config('auth.defaults.guard', 'web')]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'receive-deal-converted-alert')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
