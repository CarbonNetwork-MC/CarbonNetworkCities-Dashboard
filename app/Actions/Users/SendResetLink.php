<?php

namespace App\Actions\Users;

use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Models\User;
use App\Support\StaffAudit;
use App\Support\StaffAuthority;
use Illuminate\Support\Facades\Password;

class SendResetLink
{
    /**
     * Emails a link to choose a new password. Staff never see the link.
     *
     * @return bool false when the user got a link less than a minute ago
     */
    public function handle(User $actor, User $user): bool
    {
        // The email is sent outside a transaction, so a slow mail server does not keep other changes waiting.
        $actor = $actor->fresh() ?? $actor;
        StaffAuthority::ensure(
            StaffAuthority::has($actor, DashboardPermission::ManageUsers->value)
            && StaffAuthority::canChangeUser($actor, $user),
        );
        if (Password::sendResetLink(['email' => $user->email]) !== Password::ResetLinkSent) {
            return false;
        }

        StaffAudit::record($actor, AuditAction::UserResetLinkSent, $user);

        return true;
    }
}
