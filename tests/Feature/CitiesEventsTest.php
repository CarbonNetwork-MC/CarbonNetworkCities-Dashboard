<?php

use App\Services\CitiesEvents;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/event-test', function (CitiesEvents $events) {
        $events->send('GRANT_ADDED', 7);

        return 'ok';
    });
});

it('sends an event that Cities can read', function () {
    config(['cities.sync_stream' => 'cities:sync']);
    Redis::shouldReceive('connection')->once()->with('cities')->andReturnSelf();
    Redis::shouldReceive('command')->once()->withArgs(function (string $command, array $arguments): bool {
        [$stream, $fields, $id] = $arguments;

        return $command === 'xadd' && $stream === 'cities:sync' && $id === '*'
            && array_keys($fields) === ['schemaVersion', 'type', 'requestId', 'server', 'timestamp', 'entityId']
            && $fields['schemaVersion'] === '1' && $fields['type'] === 'GRANT_ADDED'
            && $fields['server'] === 'dashboard' && $fields['entityId'] === '7';
    });

    $this->get('/event-test')->assertOk();
});

it('sends nothing without a stream', function () {
    config(['cities.sync_stream' => '']);
    Redis::shouldReceive('connection')->never();

    $this->get('/event-test')->assertOk();
});

it('only logs an error when Redis does not answer', function () {
    config(['cities.sync_stream' => 'cities:sync']);
    Exceptions::fake();
    Redis::shouldReceive('connection')->once()->andThrow(new RuntimeException('Redis is offline'));

    $this->get('/event-test')->assertOk();

    Exceptions::assertReported(RuntimeException::class);
});

it('uses names without the prefix of the Dashboard', function () {
    expect(config('database.redis.cities.prefix'))->toBe('');
});
