<?php

use App\Enums\BankTransactionType;
use App\Models\BankCard;
use App\Models\Company;
use App\Models\CompanyBankAccount;
use App\Models\Player;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function bankPlayer(): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Banker']);
}

function bankCompany(string $number = '12345678', string $name = 'Bakery'): Company
{
    return Company::query()->create(['coc_number' => $number, 'name' => $name]);
}

function companyAccount(?Company $company = null, string $name = 'Main'): CompanyBankAccount
{
    return ($company ?? bankCompany())->bankAccounts()->create(['name' => $name, 'currency' => 'EUR', 'balance' => '10.00']);
}

it('gives companies that are already open a main account', function () {
    $open = bankCompany();
    bankCompany('87654321', 'Closed')->update(['closed_at' => now()]);

    Schema::disableForeignKeyConstraints();
    Schema::drop('company_bank_accounts');
    Schema::enableForeignKeyConstraints();
    $migration = require database_path('migrations/2026_12_29_000016_create_company_bank_accounts_table.php');
    assert($migration instanceof Migration && method_exists($migration, 'up'));
    $migration->up();

    $account = CompanyBankAccount::query()->sole();

    expect($account->company->is($open))->toBeTrue()
        ->and($account->name)->toBe('Main')
        ->and($account->currency)->toBe('EUR')
        ->and($account->balance)->toBe('0.00');
});

it('stores a company transaction once, with the player who made it', function () {
    $player = bankPlayer();
    $account = companyAccount();
    $entry = [
        'type' => BankTransactionType::Deposit,
        'amount' => '2.50',
        'balance_after' => '12.50',
        'idempotency_key' => 'atm:1',
        'player_uuid' => $player->uuid,
    ];
    $transaction = $account->transactions()->create($entry)->fresh();

    expect($transaction->type)->toBe(BankTransactionType::Deposit)
        ->and($transaction->amount)->toBe('2.50')
        ->and($transaction->balance_after)->toBe('12.50')
        ->and($transaction->player->is($player))->toBeTrue()
        ->and($transaction->companyBankAccount->is($account))->toBeTrue()
        ->and(fn () => $account->transactions()->create($entry))->toThrow(QueryException::class);
});

it('refuses a second account with the same name and removing an account with history', function () {
    $account = companyAccount();
    $company = $account->company;
    $account->transactions()->create([
        'type' => BankTransactionType::Deposit,
        'amount' => '10.00',
        'balance_after' => '10.00',
        'idempotency_key' => 'atm:1',
    ]);

    expect(fn () => companyAccount($company))->toThrow(QueryException::class)
        ->and(companyAccount($company, 'Savings')->exists)->toBeTrue()
        ->and(fn () => $account->delete())->toThrow(QueryException::class)
        ->and(fn () => $company->delete())->toThrow(QueryException::class);
});

it('refuses a balance below zero', function () {
    $account = companyAccount();

    expect(fn () => DB::table('company_bank_accounts')->where('id', $account->id)->decrement('balance', 10.01))
        ->toThrow(QueryException::class);
})->skip(fn () => DB::getDriverName() === 'sqlite', 'SQLite has no unsigned columns.');

it('allows several personal accounts without a name but every name once per player', function () {
    $player = bankPlayer();
    $account = fn (?string $name) => $player->personalBankAccounts()->create([
        'type' => 'savings',
        'name' => $name,
        'currency' => 'EUR',
        'opened_by_player_uuid' => $player->uuid,
    ]);
    $account(null);
    $account(null);
    $account('Holiday');

    expect($player->personalBankAccounts()->count())->toBe(3)
        ->and(fn () => $account('Holiday'))->toThrow(QueryException::class);
});

it('records who issued a card to whom', function () {
    $player = bankPlayer();
    $employee = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Employee']);
    $company = bankCompany();
    $card = BankCard::query()->create([
        'company_id' => $company->id,
        'player_uuid' => $player->uuid,
        'issued_by_player_uuid' => $employee->uuid,
    ])->fresh();

    expect($card->company->is($company))->toBeTrue()
        ->and($card->personalBankAccount)->toBeNull()
        ->and($card->player->is($player))->toBeTrue()
        ->and($card->issuer->is($employee))->toBeTrue()
        ->and($card->created_at)->not->toBeNull();

    $employee->delete();

    expect($card->fresh()->issuer)->toBeNull();
});
