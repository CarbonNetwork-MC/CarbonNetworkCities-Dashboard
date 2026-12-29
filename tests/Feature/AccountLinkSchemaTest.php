<?php

use App\Models\AccountLink;
use App\Models\Player;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

function createAccountLinkTestPlayer(): Player
{
    return Player::query()->create([
        'uuid' => (string) Str::uuid(),
        'username' => 'LinkTester',
    ]);
}

function createAccountLinkTestUser(): User
{
    return User::factory()->create(['uuid' => (string) Str::uuid()]);
}

it('links a player to a user', function () {
    $player = createAccountLinkTestPlayer();
    $user = createAccountLinkTestUser();
    $player->accountLink()->create(['user_uuid' => $user->uuid]);

    expect($player->accountLink->user->is($user))->toBeTrue()
        ->and($user->accountLink->player->is($player))->toBeTrue();
});

it('rejects a second user for a linked player', function () {
    $player = createAccountLinkTestPlayer();
    $player->accountLink()->create(['user_uuid' => createAccountLinkTestUser()->uuid]);

    expect(fn () => $player->accountLink()->create(['user_uuid' => createAccountLinkTestUser()->uuid]))
        ->toThrow(QueryException::class);
});

it('rejects a second player for a linked user', function () {
    $user = createAccountLinkTestUser();
    createAccountLinkTestPlayer()->accountLink()->create(['user_uuid' => $user->uuid]);

    expect(fn () => createAccountLinkTestPlayer()->accountLink()->create(['user_uuid' => $user->uuid]))
        ->toThrow(QueryException::class);
});

it('removes the link with the player or the user', function (string $deleted) {
    $player = createAccountLinkTestPlayer();
    $user = createAccountLinkTestUser();
    $player->accountLink()->create(['user_uuid' => $user->uuid]);

    ($deleted === 'player' ? $player : $user)->delete();

    expect(AccountLink::query()->count())->toBe(0);
})->with(['player', 'user']);
