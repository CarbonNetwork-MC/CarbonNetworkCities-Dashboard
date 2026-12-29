<?php

namespace App\Actions\Accounts;

use App\Models\User;

class UnlinkPlayer
{
    public function handle(User $user): void
    {
        $user->accountLink()->delete();
        $user->unsetRelation('accountLink');
    }
}
