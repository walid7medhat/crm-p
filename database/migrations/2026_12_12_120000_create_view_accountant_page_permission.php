<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * view-accountant-page: opens the Accountant page (won-deal commissions, ledger, agent
 * statements, exports) and the Accounting block in a deal's commission section.
 * super_admin gets it automatically (2026_12_12_130000); assign it to other roles or
 * users from the permissions screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::firstOrCreate(['name' => 'view-accountant-page', 'guard_name' => config('auth.defaults.guard', 'web')]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'view-accountant-page')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
