<?php

namespace App\Actions\Users;

use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Models\User;
use App\Support\StaffAudit;
use App\Support\StaffAuthority;
use Illuminate\Support\Facades\Password;

class DeleteUser
{
    /** Deletes a user with their link and roles, which also logs them out. The player in Cities stays. */
    public function handle(User $actor, User $user): void
    {
        StaffAuthority::change($actor, DashboardPermission::ManageUsers, function (User $actor) use ($user): void {
            $user = User::query()->findOrFail($user->uuid);
            StaffAuthority::ensure(StaffAuthority::canChangeUser($actor, $user));
            $playerUuid = $user->accountLink?->player_uuid;
            $before = ['roles' => $user->getRoleNames()->all(), 'player_uuid' => $playerUuid];

            Password::deleteToken($user);
            $user->tokens()->delete();
            $user->delete();
            StaffAudit::record($actor, AuditAction::UserDeleted, $user, before: $before, playerUuid: $playerUuid);
        });
    }
}
