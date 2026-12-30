<?php

use App\Actions\Bank\CorrectBalance;
use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\Company;
use App\Models\CompanyBankAccount;
use App\Models\CompanyBankTransaction;
use App\Models\PersonalBankAccount;
use App\Models\PinConsole;
use App\Models\Player;
use App\Models\User;
use App\Services\CitiesEvents;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function accountHolder(string $username = 'Customer'): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username]);
}

function banker(DashboardPermission ...$permissions): User
{
    $user = User::factory()->create();
    accountHolder('Banker')->accountLink()->create(['user_uuid' => $user->uuid]);

    return $user->givePermissionTo($permissions);
}

function personalAccount(string $balance = '10.00', ?Player $player = null): PersonalBankAccount
{
    return ($player ?? accountHolder())->personalBankAccounts()->create(['type' => 'checking', 'currency' => 'EUR', 'balance' => $balance]);
}

function businessAccount(string $balance = '10.00'): CompanyBankAccount
{
    return Company::query()->create(['coc_number' => '11111111', 'name' => 'Bakery'])
        ->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR', 'balance' => $balance]);
}

function bankPage(PersonalBankAccount|CompanyBankAccount $account, ?User $banker = null): Testable
{
    return Livewire::actingAs($banker ?? banker(DashboardPermission::ViewAccounts, DashboardPermission::CorrectAccounts))
        ->test('pages::admin.accounts.show', [
            'kind' => $account instanceof CompanyBankAccount ? 'company' : 'personal', 'account' => (string) $account->id,
        ]);
}

function placedConsole(): PinConsole
{
    $account = businessAccount();
    $plot = createPlot();
    $plot->update(['owner_company_id' => $account->company_id]);

    return PinConsole::query()->create([
        'plot_id' => $plot->id, 'company_id' => $account->company_id, 'company_bank_account_id' => $account->id,
        'world' => 'netherlands', 'x' => 1, 'y' => 2, 'z' => 3,
    ])->refresh();
}

it('needs a permission for every page and action', function () {
    $account = personalAccount();
    $console = placedConsole();
    $banker = banker(DashboardPermission::ViewCompanies);
    $pages = ['/admin/accounts', '/admin/accounts/create', "/admin/accounts/personal/{$account->id}", '/admin/consoles'];
    foreach ($pages as $page) {
        $this->actingAs($banker)->get($page)->assertForbidden();
    }
    Livewire::actingAs($banker)->test('pages::admin.consoles')->call('setActive', $console->id, false)->assertForbidden();

    $banker->syncPermissions(DashboardPermission::ViewAccounts);
    $this->get('/admin/accounts')->assertOk()->assertSee('Customer')->assertDontSee(__('dashboard.bank.open'));
    $this->get('/admin/accounts/create')->assertForbidden();
    bankPage($account, $banker)->assertOk()->assertDontSee(__('dashboard.bank.correct'))->call('correct')->assertForbidden();
    Livewire::actingAs($banker)->test('pages::admin.accounts.create')->call('save')->assertForbidden();
    expect($account->refresh()->balance)->toBe('10.00')->and($console->refresh()->is_active)->toBeTrue();
});

it('finds accounts by number, name and owner', function () {
    $account = personalAccount();
    $account->update(['name' => 'Holiday']);
    personalAccount(player: accountHolder('Stranger'));
    businessAccount();
    $page = Livewire::actingAs(banker(DashboardPermission::ViewAccounts))->test('pages::admin.accounts.index')
        ->assertSee(['Customer', 'Stranger'])->assertDontSee('Bakery');

    foreach (["#{$account->id}", 'holi', 'Custom'] as $search) {
        $page->set('search', $search)->assertSee('Customer')->assertDontSee('Stranger');
    }
    $page->set(['kind' => 'company', 'search' => 'Bake'])->assertSee('Bakery')->assertDontSee('Customer');
});

it('opens a personal account', function () {
    $player = accountHolder();
    $page = Livewire::actingAs(banker(DashboardPermission::ViewAccounts, DashboardPermission::OpenAccounts))
        ->test('pages::admin.accounts.create');

    $page->set(['playerName' => 'Nobody'])->call('save')->assertHasErrors('playerName');
    $page->set(['playerName' => 'Customer', 'name' => 'two words'])->call('save')->assertHasErrors('name');
    $page->set(['name' => 'Holiday', 'type' => 'savings'])->call('save')->assertHasNoErrors();
    $account = $player->personalBankAccounts()->firstOrFail();
    $page->assertRedirect("/admin/accounts/personal/{$account->id}");
    expect($account->only('name', 'currency', 'balance'))->toBe(['name' => 'Holiday', 'currency' => 'EUR', 'balance' => '0.00'])
        ->and($account->opened_by_player_uuid)->toBe(Player::query()->where('username', 'Banker')->value('uuid'))
        ->and(AuditLog::query()->firstOrFail()->only('action', 'subject', 'player_uuid'))
        ->toBe(['action' => 'bank_account.opened', 'subject' => "#{$account->id} Customer", 'player_uuid' => $player->uuid]);

    $page->set('name', 'holiday')->call('save')->assertHasErrors('name');
    // More accounts can have no name, up to the limit.
    foreach (range(2, 10) as $number) {
        $page->set('name', '')->call('save')->assertHasNoErrors();
    }
    $page->call('save')->assertHasErrors('name')->assertSee(__('dashboard.bank.too_many', ['max' => 10]));
    expect($player->personalBankAccounts()->count())->toBe(10);
});

it('opens a company account', function () {
    $company = businessAccount()->company;
    $page = Livewire::actingAs(banker(DashboardPermission::ViewAccounts, DashboardPermission::OpenAccounts))
        ->test('pages::admin.accounts.create')->set(['kind' => 'company', 'company' => (string) $company->id]);

    foreach (['', 'main'] as $name) {
        $page->set('name', $name)->call('save')->assertHasErrors('name');
    }
    $page->set('name', 'Savings')->call('save')->assertHasNoErrors();
    expect($company->bankAccounts()->pluck('name')->all())->toBe(['Main', 'Savings']);

    $company->update(['closed_at' => now()]);
    $page->set('name', 'More')->call('save')->assertHasErrors('company');
    expect($company->bankAccounts()->count())->toBe(2);
});

it('corrects a balance with a transaction', function (string $kind) {
    $isCompany = $kind === 'company';
    $account = $isCompany ? businessAccount('99999999999999.10') : personalAccount('99999999999999.10');
    $page = bankPage($account);

    $page->set(['amount' => '0,25', 'reason' => 'Lost in a crash'])->call('correct')->assertHasNoErrors();
    expect($account->refresh()->balance)->toBe('99999999999999.35');
    $page->set(['change' => 'take', 'amount' => '99.35', 'reason' => 'Paid twice'])->call('correct')->assertHasNoErrors();
    expect($account->refresh()->balance)->toBe('99999999999900.00');

    $rows = ($isCompany ? CompanyBankTransaction::query() : BankTransaction::query())->orderBy('id')->get();
    expect($rows->map(fn ($row) => [$row->type->value, $row->amount, $row->balance_after, $row->description, $row->data])->all())->toBe([
        ['transfer_in', '0.25', '99999999999999.35', 'Lost in a crash', ['correction' => true]],
        ['transfer_out', '99.35', '99999999999900.00', 'Paid twice', ['correction' => true]],
    ])->and(AuditLog::query()->orderByDesc('id')->firstOrFail()->after)
        ->toBe(['type' => 'transfer_out', 'amount' => '99.35', 'reason' => 'Paid twice']);
    if ($isCompany) {
        expect($rows->first()->player->username)->toBe('Banker');
    }
})->with(['personal', 'company'])->skip(
    fn (): bool => DB::getDriverName() === 'sqlite', 'SQLite stores a decimal as a float',
);

it('refuses a correction that is not possible', function () {
    $account = personalAccount('10.00');
    $page = bankPage($account)->set('reason', 'Mistake');

    foreach (['', '0', '-5', '1.005', '1e3', 'ten', '12345678901'] as $amount) {
        $page->set('amount', $amount)->call('correct')->assertHasErrors('amount');
    }
    $page->set(['change' => 'take', 'amount' => '10.01'])->call('correct')->assertHasErrors('amount')
        ->assertSee(__('dashboard.bank.not_enough_money'));
    foreach (['', '<red>Mistake', str_repeat('a', 151)] as $reason) {
        $page->set(['amount' => '1', 'reason' => $reason])->call('correct')->assertHasErrors('reason');
    }
    expect($account->refresh()->balance)->toBe('10.00')
        ->and(BankTransaction::query()->exists())->toBeFalse()->and(AuditLog::query()->exists())->toBeFalse();

    $page->set(['amount' => '10', 'reason' => 'Everything'])->call('correct')->assertHasNoErrors();
    expect($account->refresh()->balance)->toBe('0.00');
});

it('stores the same correction once', function () {
    $account = personalAccount('10.00');
    $banker = banker(DashboardPermission::CorrectAccounts);
    $correct = app(CorrectBalance::class);

    expect($correct->handle($banker, $account, true, '5.00', 'Mistake', 'same'))->toBeTrue()
        ->and($correct->handle($banker, $account, true, '5.00', 'Mistake', 'same'))->toBeFalse()
        ->and($account->refresh()->balance)->toBe('15.00')
        ->and(BankTransaction::query()->count())->toBe(1)->and(AuditLog::query()->count())->toBe(1);
});

it('does not correct the account of a closed company', function () {
    $account = businessAccount('0.00');
    $page = bankPage($account)->set(['amount' => '5', 'reason' => 'Mistake']);
    $account->company->update(['closed_at' => now()]);

    $page->call('correct')->assertHasErrors('company')->assertDontSee(__('dashboard.bank.correct_help'));
    expect($account->refresh()->balance)->toBe('0.00');
});

it('turns PIN consoles on and off', function () {
    $console = placedConsole();
    $this->mock(CitiesEvents::class)->shouldReceive('send')->twice()->with('PIN_CONSOLES_CHANGED', $console->id);
    $page = Livewire::actingAs(banker(DashboardPermission::ManagePinConsoles))->test('pages::admin.consoles')
        ->assertSee(['Bakery', 'AMS-001', __('dashboard.bank.consoles.turn_off')]);

    $page->call('setActive', $console->id, false)->call('setActive', $console->id, false)
        ->assertSee(__('dashboard.bank.consoles.turn_on'));
    expect($console->refresh()->is_active)->toBeFalse()
        ->and(AuditLog::query()->sole()->only('action', 'subject', 'before', 'after'))->toBe([
            'action' => 'pin_console.turned_off', 'subject' => 'netherlands 1 2 3',
            'before' => ['is_active' => true], 'after' => ['is_active' => false],
        ]);
    $page->call('setActive', $console->id, true)->call('setActive', 999, true);
    expect($console->refresh()->is_active)->toBeTrue();

    $console->plot->update(['owner_company_id' => null]);
    $page->set('search', 'ams')->assertSee(__('dashboard.bank.consoles.states.other_plot'))
        ->set('search', 'nothing')->assertSee(__('dashboard.bank.consoles.none'));
});
