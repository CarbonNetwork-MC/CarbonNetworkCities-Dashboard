<?php

return [
    // The Redis stream of the Cities servers, `redis.streams.sync` in their config.yml. Empty sends nothing.
    'sync_stream' => env('CITIES_SYNC_STREAM'),

    // The languages that players can use, `languages.supported` in the config.yml of Cities.
    'languages' => ['en', 'nl'],

    'starter' => [
        'account' => [
            'type' => 'checking',
            'currency' => 'EUR',
            'starting_balance' => '5000.00',
        ],
        'grants' => [
            'credit_card' => [
                'grant_type' => 'item',
                'item_internal_id' => 'carbonnetwork:credit_card',
                'quantity' => 1,
                'idempotency_key' => 'onboarding:credit_card:v1',
            ],
            'food' => [
                'grant_type' => 'item',
                'item_internal_id' => 'carbonnetwork:starter_food',
                'quantity' => 32,
                'idempotency_key' => 'onboarding:starter_food:v1',
            ],
        ],
    ],
];
