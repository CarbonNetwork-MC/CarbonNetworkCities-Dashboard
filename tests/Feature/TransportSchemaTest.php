<?php

use App\Models\BoardingArea;
use App\Models\TeleportPoint;
use App\Models\TicketNpc;
use App\Models\TransportDestination;
use Illuminate\Database\QueryException;

function transportDestination(): TransportDestination
{
    $point = TeleportPoint::query()->create([
        'name' => 'berlin-station',
        'server_name' => 'germany',
        'world' => 'berlin',
        'x' => 1.5,
        'y' => 64,
        'z' => 2.5,
        'yaw' => 0,
        'pitch' => 0,
    ]);

    return TransportDestination::query()->create([
        'name' => 'berlin',
        'display_name' => 'Berlin Hauptbahnhof',
        'teleport_point_id' => $point->id,
        'color' => '#ed7413',
        'icon_material' => 'MINECART',
        'interval_minutes' => 5,
        'first_minute' => 1,
    ]);
}

it('keeps a point that a destination uses and names destinations once', function () {
    $destination = transportDestination()->fresh();

    expect($destination->interval_minutes)->toBe(5)
        ->and($destination->first_minute)->toBe(1)
        ->and(fn () => $destination->replicate()->save())->toThrow(QueryException::class)
        ->and(fn () => $destination->teleportPoint->delete())->toThrow(QueryException::class);
});

it('removes the boarding areas together with their destination', function () {
    $destination = transportDestination();
    $bounds = [
        'world' => 'nederland', 'min_x' => -5, 'min_y' => 64, 'min_z' => 2, 'max_x' => 5, 'max_y' => 67, 'max_z' => 9,
    ];
    $area = $destination->boardingAreas()->create($bounds);
    // Another platform.
    $destination->boardingAreas()->create([...$bounds, 'min_z' => 12, 'max_z' => 19]);

    expect($area->fresh()->min_x)->toBe(-5)
        ->and($area->transportDestination->is($destination))->toBeTrue()
        ->and(BoardingArea::query()->count())->toBe(2);

    $destination->delete();

    expect(BoardingArea::query()->count())->toBe(0);
});

it('stores a ticket npc with and without a skin', function () {
    $npc = TicketNpc::query()->create([
        'display_name' => 'Station Master', 'world' => 'nederland', 'x' => 0.5, 'y' => 64, 'z' => -3.25, 'yaw' => -90,
    ])->fresh();

    expect($npc->skin_value)->toBeNull()
        ->and($npc->z)->toBe(-3.25)
        ->and($npc->yaw)->toBe(-90.0);

    $npc->update(['skin_value' => str_repeat('a', 2000), 'skin_signature' => str_repeat('b', 1000)]);

    expect($npc->fresh()->skin_value)->toHaveLength(2000);
});
