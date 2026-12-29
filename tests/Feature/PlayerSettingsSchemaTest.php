<?php

use App\Models\Player;
use App\Models\PlayerSetting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function createSettingsTestPlayer(): Player
{
    return Player::query()->create([
        'uuid' => (string) Str::uuid(),
        'username' => 'SettingsTester',
    ]);
}

it('shows the staff tag by default', function () {
    $player = createSettingsTestPlayer();
    expect($player->settings->show_staff_tag)->toBeTrue();

    DB::table('player_settings')->insert(['player_uuid' => $player->uuid]);
    expect($player->fresh()->settings->show_staff_tag)->toBeTrue();
});

it('stores a hidden staff tag', function () {
    $player = createSettingsTestPlayer();
    $player->settings()->create(['show_staff_tag' => false]);

    expect($player->fresh()->settings->show_staff_tag)->toBeFalse();
});

it('rejects a second settings row for a player', function () {
    $player = createSettingsTestPlayer();
    $player->settings()->create();

    expect(fn () => $player->settings()->create())->toThrow(QueryException::class);
});

it('removes the settings with the player', function () {
    $player = createSettingsTestPlayer();
    $player->settings()->create();

    $player->delete();

    expect(PlayerSetting::query()->count())->toBe(0);
});
