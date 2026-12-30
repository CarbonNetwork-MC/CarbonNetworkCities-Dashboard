<?php

use App\Enums\AuditSource;
use App\Models\AuditLog;
use App\Models\Player;
use App\Models\User;
use Illuminate\Support\Str;

function auditLog(array $attributes = []): AuditLog
{
    return AuditLog::query()->create([
        'source' => AuditSource::Game,
        'action' => 'plot.owner_set',
        'subject_type' => 'plot',
        'subject' => 'AMS-001',
        ...$attributes,
    ])->fresh();
}

it('records who changed what, and keeps the row when they are removed', function () {
    $staff = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Staff']);
    $owner = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Owner']);

    $log = auditLog([
        'actor_player_uuid' => $staff->uuid,
        'player_uuid' => $owner->uuid,
        'before' => ['owner_player_uuid' => null],
        'after' => ['owner_player_uuid' => $owner->uuid],
    ]);

    expect($log->source)->toBe(AuditSource::Game)
        ->and($log->actorPlayer->is($staff))->toBeTrue()
        ->and($log->actorUser)->toBeNull()
        ->and($log->player->is($owner))->toBeTrue()
        ->and($log->before)->toBe(['owner_player_uuid' => null])
        ->and($log->after)->toBe(['owner_player_uuid' => $owner->uuid])
        ->and($log->created_at)->not->toBeNull();

    $staff->delete();
    $owner->delete();

    expect($log->fresh()->actorPlayer)->toBeNull()
        ->and($log->fresh()->player)->toBeNull()
        ->and($log->fresh()->subject)->toBe('AMS-001');
});

it('records a change from the Dashboard', function () {
    $user = User::factory()->create();

    $log = auditLog(['source' => AuditSource::Dashboard, 'actor_user_uuid' => $user->uuid]);

    expect($log->actorUser->is($user))->toBeTrue()
        ->and($log->before)->toBeNull();
});

it('refuses to change or delete a row', function () {
    $log = auditLog();

    expect(fn () => $log->update(['subject' => 'AMS-002']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class)
        ->and($log->fresh()->subject)->toBe('AMS-001');
});
