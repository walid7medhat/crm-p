<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Gives the super_admin role the view-accountant-page permission, so it shows as ticked
 * on the permissions screen. super_admin keeps access by role either way.
 */
return new class extends Migration
{
    public function up(): void
    {
        $role = Role::query()->where('name', 'super_admin')->first();
        if (! $role) {
            return;
        }

        $permission = Permission::findOrCreate('view-accountant-page', $role->guard_name);
        if (! $role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = Role::query()->where('name', 'super_admin')->first();
        if ($role && $role->hasPermissionTo('view-accountant-page')) {
            $role->revokePermissionTo('view-accountant-page');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
