<?php

use App\Enums\Profession;
use App\Models\Player;
use App\Models\PlayerProfessionState;
use App\Models\PlayerProgression;
use App\Models\PlayerProgressionUpgrade;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function createProgressionTestPlayer(): Player
{
    return Player::query()->create([
        'uuid' => (string) Str::uuid(),
        'username' => 'MiningTester',
    ]);
}

it('starts a progression without experience', function () {
    $player = createProgressionTestPlayer();
    DB::table('player_progressions')->insert(['player_uuid' => $player->uuid, 'profession' => 'mining']);

    $progression = $player->progressions()->sole();
    expect($progression->profession)->toBe(Profession::Mining)
        ->and($progression->experience)->toBe('0.00');
});

it('keeps one progression per profession', function () {
    $player = createProgressionTestPlayer();
    $player->progressions()->create(['profession' => Profession::Mining, 'experience' => 350]);
    $player->progressions()->create(['profession' => Profession::Farming, 'experience' => 10]);

    expect($player->progressions()->count())->toBe(2)
        ->and(fn () => $player->progressions()->create(['profession' => Profession::Mining]))
        ->toThrow(QueryException::class);
});

it('keeps the decimals of experience', function () {
    $player = createProgressionTestPlayer();
    $player->progressions()->create(['profession' => Profession::Mining, 'experience' => 1.5]);
    PlayerProgression::query()->increment('experience', 1.55);

    expect($player->progressions()->sole()->experience)->toBe('3.05');
});

it('stores a daily bonus before a profession is chosen', function () {
    $player = createProgressionTestPlayer();
    $player->professionState()->create([
        'daily_bonus_date' => '2026-12-29',
        'daily_bonus_started_at' => '2026-12-29 10:00:00',
    ]);

    $state = $player->professionState()->sole();
    expect($state->active_profession)->toBeNull()
        ->and($state->daily_bonus_date->toDateString())->toBe('2026-12-29');
});

it('removes the progression with the player', function () {
    $player = createProgressionTestPlayer();
    $player->professionState()->create(['active_profession' => Profession::Mining]);
    $player->progressions()->create(['profession' => Profession::Mining]);

    $player->delete();

    expect(PlayerProfessionState::query()->count())->toBe(0)
        ->and(PlayerProgression::query()->count())->toBe(0);
});

it('keeps one rank per upgrade and removes it with the player', function () {
    $player = createProgressionTestPlayer();
    $upgrade = ['profession' => Profession::Mining, 'upgrade' => 'quick_hands', 'rank' => 2];
    $player->progressionUpgrades()->create($upgrade);

    expect($player->progressionUpgrades()->sole()->rank)->toBe(2)
        ->and(fn () => $player->progressionUpgrades()->create($upgrade))->toThrow(QueryException::class);

    $player->delete();
    expect(PlayerProgressionUpgrade::query()->count())->toBe(0);
});
