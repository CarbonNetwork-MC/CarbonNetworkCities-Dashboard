<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Limits linking and profile changes together, because each of them can be used to guess a code or password. */
class AccountChangeLimit
{
    private const int CHANGES_PER_MINUTE = 6;

    /**
     * Counts one attempt of the user.
     *
     * @param  string  $field  the field that shows the error
     *
     * @throws ValidationException when the user tried too often
     */
    public static function hit(User $user, string $field): void
    {
        $key = "account-changes:{$user->uuid}";
        if (RateLimiter::tooManyAttempts($key, self::CHANGES_PER_MINUTE)) {
            throw ValidationException::withMessages([
                $field => __('dashboard.too_many_changes', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key);
    }
}
