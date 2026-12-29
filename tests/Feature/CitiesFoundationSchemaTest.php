<?php

use App\Enums\BankAccountType;
use App\Enums\BankTransactionType;
use App\Enums\PlayerGrantType;
use App\Models\BankTransaction;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Player;
use App\Models\PlayerGrant;
use App\Models\PlayerInventory;
use Database\Seeders\ItemCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function createSchemaTestPlayer(): Player
{
    return Player::query()->create([
        'uuid' => (string) Str::uuid(),
        'username' => 'SchemaTester',
    ]);
}

it('creates the C5 tables and required columns', function () {
    expect(Schema::hasColumns('personal_bank_accounts', [
        'id', 'player_uuid', 'type', 'currency', 'balance', 'created_at', 'updated_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('bank_transactions', [
            'id', 'personal_bank_account_id', 'type', 'amount', 'balance_after',
            'idempotency_key', 'description', 'data', 'created_at', 'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('item_categories', [
            'id', 'internal_key', 'display_name', 'icon_material',
            'created_by_player_uuid', 'created_by_user_uuid', 'created_at', 'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('items', [
            'id', 'internal_id', 'category_id', 'display_name', 'material',
            'enabled', 'definition_version', 'data',
            'created_by_player_uuid', 'created_by_user_uuid', 'created_at', 'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('player_grants', [
            'id', 'player_uuid', 'grant_type', 'item_id', 'quantity', 'data',
            'idempotency_key', 'claimed_at', 'created_at', 'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('player_inventories', [
            'uuid', 'payload_version', 'revision', 'data', 'created_at', 'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('player_inventory_owners', [
            'player_uuid', 'server_name', 'session_id', 'expires_at',
        ]))->toBeTrue();
});

it('allows one inventory owner per player and removes it with the player', function () {
    $player = createSchemaTestPlayer();
    $owner = fn (string $server) => [
        'player_uuid' => $player->uuid, 'server_name' => $server, 'session_id' => (string) Str::uuid(), 'expires_at' => now(),
    ];
    DB::table('player_inventory_owners')->insert($owner('cities-1'));

    expect(fn () => DB::transaction(fn () => DB::table('player_inventory_owners')->insert($owner('cities-2'))))
        ->toThrow(QueryException::class);

    $player->delete();
    expect(DB::table('player_inventory_owners')->count())->toBe(0);
});

it('stores a versioned inventory and rejects a stale revision update', function () {
    $player = createSchemaTestPlayer();
    $inventory = PlayerInventory::query()->create([
        'uuid' => $player->uuid,
        'payload_version' => 1,
        'revision' => 1,
        'data' => ['version' => 1, 'sections' => [
            'storage' => [], 'armor' => [], 'offhand' => [],
        ]],
    ]);

    $updated = PlayerInventory::query()
        ->where('uuid', $player->uuid)
        ->where('revision', 1)
        ->update(['revision' => 2, 'data' => $inventory->data]);
    $staleUpdate = PlayerInventory::query()
        ->where('uuid', $player->uuid)
        ->where('revision', 1)
        ->update(['revision' => 3, 'data' => $inventory->data]);

    expect($updated)->toBe(1)
        ->and($staleUpdate)->toBe(0)
        ->and($player->inventory()->firstOrFail()->revision)->toBe(2)
        ->and($inventory->player->uuid)->toBe($player->uuid);
});

it('allows multiple checking and savings accounts for one player', function () {
    $player = createSchemaTestPlayer();

    foreach ([BankAccountType::Checking, BankAccountType::Checking, BankAccountType::Savings] as $type) {
        $player->personalBankAccounts()->create([
            'type' => $type,
            'currency' => 'EUR',
            'balance' => '0.00',
        ]);
    }

    expect($player->personalBankAccounts()->count())->toBe(3)
        ->and($player->personalBankAccounts()->where('type', 'checking')->count())->toBe(2);
});

it('stores an idempotent opening balance ledger entry', function () {
    $account = createSchemaTestPlayer()->personalBankAccounts()->create([
        'type' => BankAccountType::Checking,
        'currency' => 'EUR',
        'balance' => '5000.00',
    ]);

    $transaction = $account->transactions()->create([
        'type' => BankTransactionType::OpeningBalance,
        'amount' => '5000.00',
        'balance_after' => '5000.00',
        'idempotency_key' => 'onboarding:opening_balance:v1',
    ]);

    expect($transaction->type)->toBe(BankTransactionType::OpeningBalance)
        ->and($transaction->amount)->toBe('5000.00')
        ->and($transaction->personalBankAccount->is($account))->toBeTrue();

    expect(fn () => BankTransaction::query()->create([
        'personal_bank_account_id' => $account->getKey(),
        'type' => BankTransactionType::OpeningBalance,
        'amount' => '5000.00',
        'balance_after' => '5000.00',
        'idempotency_key' => 'onboarding:opening_balance:v1',
    ]))->toThrow(QueryException::class);
});

it('seeds immutable starter item definitions with validated food decay properties', function () {
    $this->seed(ItemCatalogSeeder::class);

    $food = Item::query()->where('internal_id', 'carbonnetwork:starter_food')->firstOrFail();
    $creditCard = Item::query()->where('internal_id', 'carbonnetwork:credit_card')->firstOrFail();
    $spoiledFood = Item::query()->where('internal_id', 'carbonnetwork:spoiled_food')->firstOrFail();

    expect($food->material)->toBe('COOKED_BEEF')
        ->and($food->enabled)->toBeTrue()
        ->and($food->definition_version)->toBe(1)
        ->and($food->data)->toMatchArray([
            'food' => [
                'shelf_life_seconds' => 86400,
                'normal_decay_rate' => 1.0,
                'refrigerated_decay_rate' => 0.25,
                'frozen_decay_rate' => 0.05,
                'spoiled_item_definition_id' => $spoiledFood->getKey(),
            ],
        ])
        ->and($spoiledFood->material)->toBe('ROTTEN_FLESH')
        ->and($spoiledFood->enabled)->toBeTrue()
        ->and($creditCard->data)->toMatchArray([
            'account_reference' => 'personal_bank_account_id',
        ])
        ->and($creditCard->enabled)->toBeTrue()
        ->and($creditCard->definition_version)->toBe(1);

    $food->internal_id = 'carbonnetwork:renamed_food';
    expect(fn () => $food->save())->toThrow(LogicException::class);

    $category = ItemCategory::query()->where('internal_key', 'food')->firstOrFail();
    $category->internal_key = 'renamed_food';
    expect(fn () => $category->save())->toThrow(LogicException::class);
});

it('seeds every euro note and coin once, and the company card', function () {
    $this->seed(ItemCatalogSeeder::class);
    $this->seed(ItemCatalogSeeder::class);

    $cash = Item::query()->where('internal_id', 'like', 'carbonnetwork:cash_eur_%')->get();

    expect($cash->pluck('data.cash.cents')->sortDesc()->values()->all())->toBe(ItemCatalogSeeder::EURO_CENTS)
        ->and($cash->pluck('data.cash.currency')->unique()->all())->toBe(['EUR'])
        ->and($cash->firstWhere('internal_id', 'carbonnetwork:cash_eur_50000')->display_name)->toBe('<green>€500')
        ->and($cash->firstWhere('internal_id', 'carbonnetwork:cash_eur_50')->display_name)->toBe('<gold>€0.50')
        ->and(Item::query()->where('internal_id', 'carbonnetwork:company_card')->sole()->data)
        ->toMatchArray(['account_reference' => 'company_id']);
});

it('gives only the cards and the schrikhek their own item model', function () {
    $this->seed(ItemCatalogSeeder::class);

    expect(Item::query()->get()->pluck('data.item_model', 'internal_id')->filter()->all())
        ->toEqual([
            'carbonnetwork:credit_card' => 'carbonnetwork:credit_card',
            'carbonnetwork:company_card' => 'carbonnetwork:company_card',
            'carbonnetwork:coc_card' => 'carbonnetwork:coc_card',
            'carbonnetwork:schrikhek' => 'carbonnetwork:schrikhek',
        ]);
});

it('allows repeat item grants with distinct idempotency keys but rejects duplicate operations', function () {
    $this->seed(ItemCatalogSeeder::class);
    $player = createSchemaTestPlayer();
    $food = Item::query()->where('internal_id', 'carbonnetwork:starter_food')->firstOrFail();

    foreach (['onboarding:starter_food:v1', 'event:starter_food:v1'] as $idempotencyKey) {
        $player->grants()->create([
            'grant_type' => PlayerGrantType::Item,
            'item_id' => $food->getKey(),
            'quantity' => 32,
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    expect(PlayerGrant::query()->whereBelongsTo($player)->count())->toBe(2)
        ->and($food->playerGrants()->count())->toBe(2);

    expect(fn () => PlayerGrant::query()->create([
        'player_uuid' => $player->uuid,
        'grant_type' => PlayerGrantType::Item,
        'item_id' => $food->getKey(),
        'quantity' => 1,
        'idempotency_key' => 'onboarding:starter_food:v1',
    ]))->toThrow(QueryException::class);
});

it('defines the approved starter account and grants', function () {
    expect(config('cities.starter.account'))->toMatchArray([
        'type' => 'checking',
        'currency' => 'EUR',
        'starting_balance' => '5000.00',
    ])->and(config('cities.starter.grants.credit_card'))->toMatchArray([
        'grant_type' => 'item',
        'item_internal_id' => 'carbonnetwork:credit_card',
        'quantity' => 1,
    ])->and(config('cities.starter.grants.food'))->toMatchArray([
        'grant_type' => 'item',
        'item_internal_id' => 'carbonnetwork:starter_food',
        'quantity' => 32,
    ]);
});
