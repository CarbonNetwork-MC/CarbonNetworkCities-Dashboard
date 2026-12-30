<?php

use App\Models\ElevatorFloor;
use Illuminate\Database\QueryException;

it('keeps the place of an elevator floor and allows it once', function () {
    $floor = ElevatorFloor::query()->create([
        'world' => 'nederland',
        'y' => -12,
        'min_x' => -3,
        'min_z' => 4,
        'max_x' => -1,
        'max_z' => 6,
    ])->fresh();

    expect($floor->only(['world', 'y', 'min_x', 'min_z', 'max_x', 'max_z']))->toBe([
        'world' => 'nederland', 'y' => -12, 'min_x' => -3, 'min_z' => 4, 'max_x' => -1, 'max_z' => 6,
    ])->and(fn () => $floor->replicate()->save())->toThrow(QueryException::class);

    // The next level has the same corners.
    $floor->replicate()->fill(['y' => -8])->save();

    expect(ElevatorFloor::query()->count())->toBe(2);
});
