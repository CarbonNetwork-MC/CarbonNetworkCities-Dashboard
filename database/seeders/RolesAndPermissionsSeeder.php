<?php

namespace Database\Seeders;

use App\Enums\DashboardPermission;
use App\Enums\DashboardRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/** Safe to run again, also in production. It keeps existing roles, assignments and unknown permissions. */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DashboardPermission::cases() as $permission) {
            Permission::query()->updateOrCreate(
                ['name' => $permission->value, 'guard_name' => 'web'],
                ['display_name' => $permission->displayName()],
            );
        }

        foreach (DashboardRole::cases() as $role) {
            Role::query()->firstOrCreate(['name' => $role->value, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
