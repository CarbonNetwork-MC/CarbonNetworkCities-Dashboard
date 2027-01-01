<?php

use App\Enums\TransportType;
use App\Models\BoardingArea;
use App\Models\TeleportPoint;
use App\Models\TicketNpc;
use App\Models\TransportDestination;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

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
        ->and($destination->price_cents)->toBe(0)
        ->and(fn () => $destination->replicate()->save())->toThrow(QueryException::class)
        ->and(fn () => $destination->teleportPoint->delete())->toThrow(QueryException::class);
});

it('is a train until staff choose another known type', function () {
    $destination = transportDestination();
    expect($destination->fresh()->type)->toBe(TransportType::Train);

    foreach (TransportType::cases() as $type) {
        $destination->update(['type' => $type]);
        expect($destination->fresh()->type)->toBe($type);
    }

    expect(fn () => DB::table('transport_destinations')->update(['type' => 'rocket']))->toThrow(QueryException::class);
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

it('removes the choice of an npc together with the npc or the destination', function () {
    $destination = transportDestination();
    $attributes = ['display_name' => 'Station Master', 'world' => 'nederland', 'x' => 1, 'y' => 64, 'z' => 1, 'yaw' => 0];
    $first = TicketNpc::query()->create($attributes);
    $second = TicketNpc::query()->create($attributes);
    $first->transportDestinations()->attach($destination);
    $second->transportDestinations()->attach($destination);

    expect($first->transportDestinations()->sole()->is($destination))->toBeTrue()
        ->and(fn () => $first->transportDestinations()->attach($destination))->toThrow(QueryException::class);

    $first->delete();
    $this->assertDatabaseCount('ticket_npc_destinations', 1);

    $destination->delete();
    $this->assertDatabaseCount('ticket_npc_destinations', 0);
    expect(TicketNpc::query()->count())->toBe(1);
});
