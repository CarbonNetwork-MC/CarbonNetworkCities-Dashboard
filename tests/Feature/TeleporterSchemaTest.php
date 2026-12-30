<?php

use App\Models\Teleporter;
use App\Models\TeleportPoint;
use Illuminate\Database\QueryException;

function teleportPoint(): TeleportPoint
{
    return TeleportPoint::query()->create([
        'name' => 'central-station',
        'server_name' => 'netherlands',
        'world' => 'nederland',
        'x' => -10.123456789,
        'y' => 64.5,
        'z' => 20.5,
        'yaw' => -90,
        'pitch' => 12.5,
    ]);
}

it('keeps the exact place and direction of a point', function () {
    $point = teleportPoint()->fresh();

    expect($point->x)->toBe(-10.123456789)
        ->and($point->y)->toBe(64.5)
        ->and($point->yaw)->toBe(-90.0)
        ->and($point->pitch)->toBe(12.5)
        ->and(fn () => $point->replicate()->save())->toThrow(QueryException::class);
});

it('allows one teleporter per block and keeps a point that is used', function () {
    $point = teleportPoint();
    $teleporter = $point->teleporters()->create(['world' => 'nederland', 'x' => 1, 'y' => 64, 'z' => -2]);

    expect($teleporter->fresh()->teleportPoint->is($point))->toBeTrue()
        ->and(fn () => $teleporter->replicate()->save())->toThrow(QueryException::class)
        ->and(fn () => $point->delete())->toThrow(QueryException::class);

    $teleporter->delete();
    $point->delete();

    expect(TeleportPoint::query()->count())->toBe(0)
        ->and(Teleporter::query()->count())->toBe(0);
});
