<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * view-broker-leads: user sees Lead Pool "Broker" leads, the Broker badge / filter, and can
 * mark or unmark a lead as broker. super_admin and admin always can. Not given to any role
 * here — grant it per user (e.g. a branch admin) from the permissions screen.
 * The broker words / domains list stays super_admin only.
 */
return new class extends Migration
{
    private const NAME = 'view-broker-leads';

    public function up(): void
    {
        Permission::findOrCreate(self::NAME, config('auth.defaults.guard', 'web'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', self::NAME)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
