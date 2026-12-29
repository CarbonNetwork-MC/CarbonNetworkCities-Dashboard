<?php

namespace App\Actions\Accounts;

use App\Models\AccountLink;
use App\Models\AccountLinkCode;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LinkPlayer
{
    /**
     * Uses a code once. A failed link keeps the code.
     *
     * @throws ValidationException when the code cannot be used
     */
    public function handle(User $user, string $code): AccountLink
    {
        try {
            return DB::transaction(function () use ($user, $code): AccountLink {
                // The database clock decides, because Cities also sets the expiry time with it.
                $linkCode = AccountLinkCode::query()
                    ->where('code_hash', AccountLinkCode::hash($code))
                    ->whereRaw('expires_at > CURRENT_TIMESTAMP')
                    ->lockForUpdate()
                    ->first();
                if ($linkCode === null) {
                    throw ValidationException::withMessages(['code' => __('dashboard.link.invalid_code')]);
                }

                $linkCode->delete();

                return AccountLink::query()->create([
                    'player_uuid' => $linkCode->player_uuid,
                    'user_uuid' => $user->uuid,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('dashboard.link.already_linked')]);
        }
    }
}
