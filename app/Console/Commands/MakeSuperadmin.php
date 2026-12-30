<?php

namespace App\Console\Commands;

use App\Enums\AuditAction;
use App\Enums\DashboardRole;
use App\Models\Role;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('users:make-superadmin {email : The email address of a registered user}')]
#[Description('Give a registered user every permission in the Dashboard')]
class MakeSuperadmin extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', Str::lower((string) $this->argument('email')))->first();
        if ($user === null) {
            $this->error('No user has this email address. Register the user first.');

            return self::FAILURE;
        }

        $role = Role::query()->where('name', DashboardRole::Superadmin->value)->where('guard_name', 'web')->first();
        if ($role === null) {
            $this->error('The role does not exist. Run: php artisan db:seed --class=RolesAndPermissionsSeeder');

            return self::FAILURE;
        }

        if (! $user->hasRole($role)) {
            DB::transaction(function () use ($user, $role): void {
                $user->assignRole($role);
                StaffAudit::record(null, AuditAction::UserRoleAdded, $user, after: ['role' => $role->name]);
            });
        }
        $this->info($user->name.' is now a Superadmin.');

        return self::SUCCESS;
    }
}
