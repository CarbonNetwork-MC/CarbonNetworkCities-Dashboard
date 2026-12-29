<?php

namespace App\Actions\Accounts;

use App\Models\User;

class UpdateProfile
{
    public function handle(User $user, string $name, string $email, string $locale): void
    {
        $user->fill(['name' => $name, 'email' => $email, 'locale' => $locale]);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
    }
}
