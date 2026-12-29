<?php

namespace App\Actions\Auth;

use App\Models\User;

class RegisterUser
{
    /** The User model hashes the password. */
    public function handle(string $name, string $email, string $password, string $locale): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'locale' => $locale,
        ]);
    }
}
