<?php

use App\Enums\BankTransactionType;
use App\Models\Company;
use App\Models\PinConsole;
use App\Models\Player;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

function pinConsole(): PinConsole
{
    $company = Company::query()->create(['coc_number' => '12345678', 'name' => 'Bakery']);
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Banker']);

    return PinConsole::query()->create([
        'plot_id' => createPlot()->id,
        'company_id' => $company->id,
        'company_bank_account_id' => $company->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR'])->id,
        'world' => 'netherlands',
        'x' => 1,
        'y' => 2,
        'z' => 3,
        'placed_by_player_uuid' => $player->uuid,
    ]);
}

it('starts active and allows one console per block', function () {
    $console = pinConsole()->fresh();

    expect($console->is_active)->toBeTrue()
        ->and($console->company->name)->toBe('Bakery')
        ->and($console->companyBankAccount->name)->toBe('Main')
        ->and($console->placedBy->username)->toBe('Banker')
        ->and(fn () => $console->replicate()->save())->toThrow(QueryException::class);
});

it('removes a console with its plot, and keeps it when the bank employee is removed', function () {
    $console = pinConsole();

    $console->placedBy->delete();
    expect($console->fresh()->placed_by_player_uuid)->toBeNull();

    $console->plot->delete();
    expect(PinConsole::query()->count())->toBe(0);
});

it('stores both sides of a payment', function () {
    $account = pinConsole()->companyBankAccount;
    $entry = ['amount' => '2.50', 'balance_after' => '2.50', 'idempotency_key' => 'pin:1'];
    $personal = Player::query()->sole()->personalBankAccounts()->create(['type' => 'checking', 'currency' => 'EUR']);

    $received = $account->transactions()->create(['type' => BankTransactionType::PaymentReceived, ...$entry]);
    $paid = $personal->transactions()->create(['type' => BankTransactionType::Payment, ...$entry]);

    expect($received->fresh()->type)->toBe(BankTransactionType::PaymentReceived)
        ->and($paid->fresh()->type)->toBe(BankTransactionType::Payment);
});
