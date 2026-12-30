<?php

namespace App\Actions\Grants;

use App\Enums\AuditAction;
use App\Enums\AuditSource;
use App\Enums\PlayerGrantType;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\Player;
use App\Models\PlayerGrant;
use App\Models\User;
use App\Services\CitiesEvents;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddGrant
{
    /** GrantAddedHandler in Cities listens to the same type. */
    private const EVENT_TYPE = 'GRANT_ADDED';

    /** One full inventory. More would never fit, so the player could not claim it. */
    public const MAX_QUANTITY = 2304;

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * Sets items ready for a player and lets Cities tell the player.
     *
     * @param  string  $requestId  identifies the form, so sending it twice adds one grant
     *
     * @throws ValidationException when the player or item cannot be used
     */
    public function handle(User $actor, string $username, int $itemId, int $quantity, string $requestId): PlayerGrant
    {
        // Usernames are not unique, because an old name can be taken by someone else. The last one to join has it now.
        $player = Player::query()->where('username', $username)->orderByDesc('last_login')->first();
        if ($player === null) {
            throw ValidationException::withMessages(['username' => __('dashboard.grants.player_not_found')]);
        }

        $item = Item::query()->find($itemId);
        if ($item === null || ! $item->isGrantable()) {
            throw ValidationException::withMessages(['item_id' => __('dashboard.grants.item_unavailable')]);
        }

        $key = ['player_uuid' => $player->uuid, 'idempotency_key' => "staff:{$requestId}"];
        try {
            $grant = DB::transaction(function () use ($actor, $item, $quantity, $key): PlayerGrant {
                $grant = PlayerGrant::query()->create([
                    ...$key,
                    'grant_type' => PlayerGrantType::Item,
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                ]);
                AuditLog::query()->create([
                    'source' => AuditSource::Dashboard,
                    'actor_user_uuid' => $actor->uuid,
                    'action' => AuditAction::GrantAdded->value,
                    'subject_type' => 'grant',
                    'subject' => $item->internal_id,
                    'player_uuid' => $grant->player_uuid,
                    'after' => $grant->auditValues(),
                ]);

                return $grant;
            });
        } catch (UniqueConstraintViolationException) {
            return PlayerGrant::query()->where($key)->firstOrFail();
        }

        $this->citiesEvents->send(self::EVENT_TYPE, $grant->id);

        return $grant;
    }
}
