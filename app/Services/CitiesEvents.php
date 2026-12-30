<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Throwable;

/** Tells the Cities servers about changes. They read the change itself from the database. */
class CitiesEvents
{
    /** RedisEventContext in Carbon-Redis checks this version. */
    private const SCHEMA_VERSION = '1';

    private const MAX_STREAM_LENGTH = 10000;

    /**
     * Sends the event after the response, so the page never waits for Redis. Call it after the database transaction. A
     * failure is only logged, because the change is already saved.
     */
    public function send(string $type, int|string $entityId): void
    {
        $stream = config('cities.sync_stream');
        if (blank($stream)) {
            return;
        }

        defer(function () use ($stream, $type, $entityId): void {
            try {
                Redis::connection('cities')->command('xadd', [
                    $stream,
                    [
                        'schemaVersion' => self::SCHEMA_VERSION,
                        'type' => $type,
                        'requestId' => (string) str()->uuid(),
                        'server' => 'dashboard',
                        'timestamp' => now('UTC')->toIso8601ZuluString(),
                        'entityId' => (string) $entityId,
                    ],
                    '*',
                    ['trim' => ['MAXLEN', '~', self::MAX_STREAM_LENGTH]],
                ]);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
