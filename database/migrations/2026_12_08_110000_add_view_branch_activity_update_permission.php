<?php

use App\Support\OwnerPulse\OwnerPulseAccess;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * `view-branch-activity-update`: open Activity Update (owner pulse) for your own branch's
 * leads only. Not granted to anyone here — give it from the user's permissions screen.
 * super_admin and user #30 keep seeing every branch without it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate(OwnerPulseAccess::BRANCH_PERMISSION, config('auth.defaults.guard', 'api'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', OwnerPulseAccess::BRANCH_PERMISSION)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
