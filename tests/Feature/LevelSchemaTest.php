<?php

use App\Enums\LevelGoalType;
use App\Models\LevelGoal;
use App\Models\Player;
use Database\Seeders\LevelGoalSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('seeds the first goals of the Cities level', function () {
    $this->seed(LevelGoalSeeder::class);

    $mining = LevelGoal::query()->where('type', LevelGoalType::MiningLevel)->orderBy('target')->pluck('experience', 'target');
    $blocks = LevelGoal::query()->where('type', LevelGoalType::BlocksMined)->orderBy('target')->pluck('experience', 'target');

    expect($mining->keys()->all())->toBe(range(2, 25))
        ->and($mining->only([2, 10, 11, 20, 21, 24, 25])->values()->all())->toBe([10, 10, 15, 15, 20, 20, 50])
        ->and($blocks->all())->toBe([
            500 => 5, 1000 => 10, 2500 => 10, 5000 => 15, 10000 => 15, 15000 => 20, 25000 => 25, 50000 => 30, 100000 => 50,
        ]);
});

it('keeps what staff changed and only adds types without goals', function () {
    $this->seed(LevelGoalSeeder::class);
    LevelGoal::query()->where('type', LevelGoalType::MiningLevel)->where('target', '>', 2)->delete();
    LevelGoal::query()->where('type', LevelGoalType::MiningLevel)->update(['experience' => 12]);
    LevelGoal::query()->where('type', LevelGoalType::BlocksMined)->delete();

    $this->seed(LevelGoalSeeder::class);

    expect(LevelGoal::query()->where('type', LevelGoalType::MiningLevel)->sole()->experience)->toBe(12)
        ->and(LevelGoal::query()->where('type', LevelGoalType::BlocksMined)->count())->toBe(9);
});

it('starts players at level 0 and stores every goal and counter of a player once', function (string $table, array $values) {
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Builder']);
    expect($player->refresh()->level)->toBe(0);

    $row = ['player_uuid' => $player->uuid, ...$values];
    DB::table($table)->insert($row);
    expect(fn () => DB::transaction(fn () => DB::table($table)->insert($row)))->toThrow(UniqueConstraintViolationException::class);

    $player->delete();
    expect(DB::table($table)->count())->toBe(0);
})->with([
    ['player_level_goals', ['goal' => 'mining_level:2', 'experience' => 10]],
    ['player_counters', ['counter' => 'blocks_mined', 'value' => 1]],
]);
