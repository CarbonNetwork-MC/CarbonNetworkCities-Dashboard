<?php

namespace App\Actions\Lists;

use App\Enums\AuditAction;
use App\Models\ChatColor;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Auth\Access\AuthorizationException;

class DeleteChatColor
{
    public function __construct(private readonly ChangeLists $changeLists) {}

    /**
     * Deletes a chat color, also from the players who have it.
     *
     * @throws AuthorizationException when it is a standard color
     */
    public function handle(User $actor, int $colorId): void
    {
        $this->changeLists->handle(function () use ($actor, $colorId): ChatColor {
            $color = ChatColor::query()->lockForUpdate()->findOrFail($colorId);
            throw_if($color->isStandard(), AuthorizationException::class);
            $before = [...$color->auditValues(), 'players' => $color->playerCount()];

            $color->delete();
            StaffAudit::record($actor, AuditAction::ChatColorRemoved, $color, before: $before);

            return $color;
        });
    }
}
