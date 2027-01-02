<?php

use App\Enums\LevelGoalType;
use App\Models\ChatColor;
use App\Models\LevelColor;
use App\Models\LevelGoal;
use App\Models\Player;
use App\Models\SecretSign;
use Database\Seeders\LevelColorSeeder;
use Database\Seeders\LevelGoalSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('seeds the first goals of the Cities level', function () {
    $this->seed(LevelGoalSeeder::class);

    $mining = LevelGoal::query()->where('type', LevelGoalType::MiningLevel)->orderBy('target')->pluck('experience', 'target');
    $blocks = LevelGoal::query()->where('type', LevelGoalType::BlocksMined)->orderBy('target')->pluck('experience', 'target');

    $goals = fn (LevelGoalType $type) => LevelGoal::query()->where('type', $type)->orderBy('target')->pluck('experience', 'target')->all();
    expect($goals(LevelGoalType::BlocksWalked))->toBe([
        1000 => 5, 5000 => 5, 10000 => 10, 25000 => 10, 50000 => 15, 100000 => 15, 250000 => 20, 500000 => 25, 1000000 => 30,
    ])->and($goals(LevelGoalType::Journeys))->toBe([1 => 10, 10 => 5, 25 => 5, 50 => 10, 100 => 15, 250 => 20, 500 => 25])
        ->and($goals(LevelGoalType::PinPayments))->toBe([1 => 10, 10 => 5, 50 => 10, 100 => 10, 250 => 15, 500 => 20, 1000 => 25])
        ->and($goals(LevelGoalType::ItemsRecycled))->toBe([100 => 5])
        ->and($goals(LevelGoalType::HoursPlayed))->toBe([
            1 => 5, 5 => 5, 10 => 10, 25 => 10, 50 => 15, 100 => 20, 250 => 25, 500 => 30, 1000 => 40,
        ])
        ->and($goals(LevelGoalType::DaysPlayed))->toBe([7 => 5, 30 => 10, 100 => 20, 365 => 40])
        ->and($goals(LevelGoalType::RegionDiscovered))->toBe([1 => 15])
        ->and($goals(LevelGoalType::CityCompleted))->toBe([1 => 20])
        ->and($goals(LevelGoalType::SecretFound))->toBe([1 => 10]);

    $firsts = [
        'first_house' => 50, 'first_company' => 50, 'first_job' => 15, 'first_atm_use' => 10,
        'dashboard_linked' => 10, 'first_sale' => 5,
    ];
    foreach ($firsts as $type => $experience) {
        expect($goals(LevelGoalType::from($type)))->toBe([1 => $experience]);
    }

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

it('has a new level color every five levels and keeps what staff changed', function () {
    $this->seed(LevelColorSeeder::class);

    $colors = fn () => LevelColor::query()->with('color')->orderBy('level')->get()->pluck('color.name', 'level')->all();
    expect(array_keys($colors()))->toBe(range(0, 60, 5))
        ->and(array_unique($colors()))->toHaveCount(13)
        ->and($colors()[0])->toBe('gray');

    LevelColor::query()->where('level', '>', 5)->delete();
    $this->seed(LevelColorSeeder::class);
    expect($colors())->toBe([0 => 'gray', 5 => 'white']);

    $white = ChatColor::query()->where('name', 'white')->sole();
    expect(fn () => DB::transaction(fn () => LevelColor::query()->create(['level' => 0, 'color_id' => $white->id])))
        ->toThrow(UniqueConstraintViolationException::class);

    $white->delete();
    expect($colors())->toBe([0 => 'gray']);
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

it('keeps the place of a secret sign and allows it once', function () {
    $sign = SecretSign::query()->create(['world' => 'nederland', 'x' => -3, 'y' => -12, 'z' => 4])->fresh();

    expect($sign->only(['world', 'x', 'y', 'z']))->toBe(['world' => 'nederland', 'x' => -3, 'y' => -12, 'z' => 4])
        ->and(fn () => DB::transaction(fn () => $sign->replicate()->save()))->toThrow(UniqueConstraintViolationException::class);

    $sign->replicate()->fill(['world' => 'berlin'])->save();
    expect(SecretSign::query()->count())->toBe(2);
});
