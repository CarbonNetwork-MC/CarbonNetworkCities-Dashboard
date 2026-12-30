<?php

namespace App\Actions\Grants;

use App\Enums\AuditAction;
use App\Enums\AuditSource;
use App\Models\AuditLog;
use App\Models\PlayerGrant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemoveGrant
{
    /** Takes back a grant. Returns false when the player already claimed it or someone else removed it. */
    public function handle(User $actor, int $grantId): bool
    {
        return DB::transaction(function () use ($actor, $grantId): bool {
            // Cities locks the same row to claim a grant, so a grant is either claimed or removed.
            $grant = PlayerGrant::query()->whereKey($grantId)->lockForUpdate()->first();
            if ($grant === null || $grant->claimed_at !== null) {
                return false;
            }

            $grant->delete();
            AuditLog::query()->create([
                'source' => AuditSource::Dashboard,
                'actor_user_uuid' => $actor->uuid,
                'action' => AuditAction::GrantRemoved->value,
                'subject_type' => 'grant',
                'subject' => $grant->item->internal_id ?? $grant->grant_type->value,
                'player_uuid' => $grant->player_uuid,
                'before' => $grant->auditValues(),
            ]);

            return true;
        });
    }
}
