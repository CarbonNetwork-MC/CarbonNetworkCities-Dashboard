<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Enums\AuditSource;
use App\Models\AuditLog;
use App\Models\ChatColor;
use App\Models\Country;
use App\Models\Player;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

/** Records changes of users, roles, players and lists. The email address of a user is never recorded. */
class StaffAudit
{
    /**
     * @param  User|null  $actor  null for the console
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        ?User $actor,
        AuditAction $action,
        User|Role|Player|ChatColor|Country $subject,
        ?array $before = null,
        ?array $after = null,
        ?string $playerUuid = null,
    ): void {
        AuditLog::query()->create([
            'source' => AuditSource::Dashboard,
            'actor_user_uuid' => $actor?->uuid,
            'action' => $action->value,
            'subject_type' => Str::before($action->value, '.'),
            'subject' => Str::limit($subject instanceof Player ? $subject->username : $subject->name, 180),
            'player_uuid' => $playerUuid,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
