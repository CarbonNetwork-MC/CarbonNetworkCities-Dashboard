<?php

use App\Enums\FridgeApplianceType;
use App\Enums\PlotType;
use App\Models\City;
use App\Models\Country;
use App\Models\Fridge;
use App\Models\Player;
use App\Models\Plot;
use App\Models\PlotLock;
use App\Models\Region;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

function createPlot(string $code = 'AMS-001'): Plot
{
    $country = Country::query()->firstOrCreate(['iso' => 'NL'], ['name' => 'Netherlands', 'flag_code' => 'nl']);
    $city = City::query()->firstOrCreate(
        ['name' => 'amsterdam'],
        ['display_name' => 'Amsterdam', 'country_id' => $country->id],
    );
    $bounds = ['world' => 'netherlands', 'min_x' => 0, 'min_y' => 0, 'min_z' => 0, 'max_x' => 20, 'max_y' => 20, 'max_z' => 20];
    $region = Region::query()->firstOrCreate(
        ['name' => 'centre'],
        ['display_name' => 'Centre', 'city_id' => $city->id, ...$bounds],
    );

    return Plot::query()->create([
        'code' => $code,
        'name' => 'Canal House',
        'type' => PlotType::House,
        'region_id' => $region->id,
        ...$bounds,
    ]);
}

function createPlotPlayer(string $username = 'Owner'): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username]);
}

it('connects a plot to its region, owner and members', function () {
    $owner = createPlotPlayer();
    $member = createPlotPlayer('Member');
    $plot = createPlot();
    $plot->owner()->associate($owner)->save();
    $plot->members()->attach($member);

    $plot = $plot->fresh();

    expect($plot->type)->toBe(PlotType::House)
        ->and($plot->region->city->name)->toBe('amsterdam')
        ->and($plot->region->plots)->toHaveCount(1)
        ->and($plot->owner->username)->toBe('Owner')
        ->and($plot->members->pluck('username')->all())->toBe(['Member'])
        ->and($plot->teleport_x)->toBeNull();
});

it('refuses a second plot with the same code and a member who is already added', function () {
    $plot = createPlot();
    $member = createPlotPlayer();
    $plot->members()->attach($member);

    expect(fn () => createPlot())->toThrow(QueryException::class)
        ->and(fn () => $plot->members()->attach($member))->toThrow(QueryException::class);
});

it('keeps a region with plots and a plot with fridges', function () {
    $plot = createPlot();
    $region = $plot->region;
    $fridge = Fridge::query()->create([
        'uuid' => (string) Str::uuid(),
        'appliance_type' => FridgeApplianceType::Refrigerator,
        'world' => 'netherlands',
        'x' => 1,
        'y' => 1,
        'z' => 1,
        'owner_plot_id' => $plot->id,
    ]);

    expect(fn () => $region->delete())->toThrow(QueryException::class)
        ->and(fn () => $plot->delete())->toThrow(QueryException::class)
        ->and($fridge->ownerPlot->is($plot))->toBeTrue()
        ->and($plot->fridges)->toHaveCount(1);

    $fridge->delete();
    $plot->fresh()->delete();
    $region->fresh()->delete();

    expect(Region::query()->count())->toBe(0);
});

it('keeps the plot when its owner is removed, and removes memberships', function () {
    $owner = createPlotPlayer();
    $member = createPlotPlayer('Member');
    $plot = createPlot();
    $plot->owner()->associate($owner)->save();
    $plot->members()->attach($member);

    $owner->delete();
    $member->delete();

    expect($plot->fresh()->owner_player_uuid)->toBeNull()
        ->and($plot->members()->count())->toBe(0);
});

it('only lets members of the plot open a lock', function () {
    $plot = createPlot();
    $member = createPlotPlayer('Member');
    $stranger = createPlotPlayer('Stranger');
    $plot->members()->attach($member);
    $lock = $plot->locks()->create(['world' => 'netherlands', 'x' => 1, 'y' => 1, 'z' => 1]);

    $lock->members()->attach($member, ['plot_id' => $plot->id]);

    expect($lock->members->pluck('username')->all())->toBe(['Member'])
        ->and(fn () => $lock->members()->attach($stranger, ['plot_id' => $plot->id]))->toThrow(QueryException::class);

    $plot->members()->detach($member);

    expect($lock->members()->count())->toBe(0)
        ->and($plot->locks()->count())->toBe(1);
});

it('allows one lock per block and removes locks with their plot', function () {
    $plot = createPlot();
    $member = createPlotPlayer('Member');
    $plot->members()->attach($member);
    $block = ['world' => 'netherlands', 'x' => 1, 'y' => 1, 'z' => 1];
    $lock = $plot->locks()->create($block);
    $lock->members()->attach($member, ['plot_id' => $plot->id]);

    expect(fn () => $plot->locks()->create($block))->toThrow(QueryException::class);

    $plot->delete();

    expect(PlotLock::query()->count())->toBe(0);
});
