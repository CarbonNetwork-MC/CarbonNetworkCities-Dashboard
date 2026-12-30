<?php

namespace App\Actions\Users;

use App\Actions\Accounts\UnlinkPlayer;
use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Models\User;
use App\Support\StaffAudit;
use App\Support\StaffAuthority;

class UnlinkUser
{
    public function __construct(private readonly UnlinkPlayer $unlinkPlayer) {}

    /** Removes the link between a user and their player. */
    public function handle(User $actor, User $user): void
    {
        StaffAuthority::change($actor, DashboardPermission::ManageUsers, function (User $actor) use ($user): void {
            $user = User::query()->findOrFail($user->uuid);
            StaffAuthority::ensure(StaffAuthority::canChangeUser($actor, $user));
            $player = $user->accountLink?->player;
            if ($player === null) {
                return;
            }

            $this->unlinkPlayer->handle($user);
            StaffAudit::record(
                $actor, AuditAction::UserUnlinked, $user,
                before: ['player_uuid' => $player->uuid], playerUuid: $player->uuid,
            );
        });
    }
}
