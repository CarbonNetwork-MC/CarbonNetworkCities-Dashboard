<?php

use App\Models\City;
use App\Models\Country;
use App\Models\Region;
use Illuminate\Database\QueryException;

function createRegion(string $name = 'centre'): Region
{
    $country = Country::query()->firstOrCreate(['iso' => 'NL'], ['name' => 'Netherlands', 'flag_code' => 'nl']);
    $city = City::query()->firstOrCreate(
        ['name' => 'amsterdam'],
        ['display_name' => 'Amsterdam', 'country_id' => $country->id],
    );

    return Region::query()->create([
        'name' => $name,
        'display_name' => 'Centre',
        'city_id' => $city->id,
        'world' => 'netherlands',
        'min_x' => -20,
        'min_y' => -64,
        'min_z' => -10,
        'max_x' => 20,
        'max_y' => 319,
        'max_z' => 10,
    ]);
}

it('connects a region to its city and country', function () {
    $region = createRegion()->fresh();

    expect($region->city->country->iso)->toBe('NL')
        ->and($region->is_discoverable)->toBeTrue()
        ->and($region->min_x)->toBe(-20)
        ->and($region->city->regions)->toHaveCount(1);
});

it('refuses a second region or city with the same name', function () {
    $region = createRegion();

    expect(fn () => createRegion())->toThrow(QueryException::class)
        ->and(fn () => City::query()->create([
            'name' => 'amsterdam',
            'display_name' => 'Copy',
            'country_id' => $region->city->country_id,
        ]))->toThrow(QueryException::class);
});

it('keeps a city and country that are still in use', function () {
    $region = createRegion();
    $city = $region->city;
    $country = $city->country;

    expect(fn () => $city->delete())->toThrow(QueryException::class)
        ->and(fn () => $country->delete())->toThrow(QueryException::class);

    $region->delete();
    $city->fresh()->delete();
    $country->fresh()->delete();

    expect(Country::query()->count())->toBe(0);
});
