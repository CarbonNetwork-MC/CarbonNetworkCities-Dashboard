<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Str;

class ResetUserPassword
{
    /**
     * The new remember token ends remembered logins.
     * The auth.session middleware ends other sessions, because the password changed.
     */
    public function handle(User $user, string $password): void
    {
        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();
    }
}
