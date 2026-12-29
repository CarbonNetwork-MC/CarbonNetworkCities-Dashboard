<?php

use App\Models\Country;
use App\Models\GameClock;
use App\Models\Item;
use App\Models\Player;
use App\Models\User;

it('can seed a shared server repeatedly without test data', function (string $environment) {
    app()->detectEnvironment(fn (): string => $environment);

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
    $counts = [Country::query()->count(), Item::query()->count()];
    GameClock::query()->whereKey(1)->update(['time_scale' => '2.000000', 'version' => 5]);

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    $clock = GameClock::query()->sole();
    expect($clock->time_scale)->toBe('2.000000')
        ->and($clock->version)->toBe(5)
        ->and([Country::query()->count(), Item::query()->count()])->toBe($counts)
        ->and(min($counts))->toBeGreaterThan(0)
        ->and(Player::query()->exists())->toBeFalse()
        ->and(User::query()->exists())->toBeFalse();
})->with(['staging', 'production']);

it('adds test data in a local environment', function () {
    app()->detectEnvironment(fn (): string => 'local');

    $this->artisan('db:seed')->assertSuccessful();

    expect(Player::query()->exists())->toBeTrue()
        ->and(User::query()->exists())->toBeTrue();
});
