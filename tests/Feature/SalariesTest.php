<?php

use App\Actions\Salaries\PaySalaries;
use App\Actions\Salaries\SaveSalarySettings;
use App\Actions\Shop\FinishSale;
use App\Enums\DashboardPermission;
use App\Enums\TipScheme;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanyEarning;
use App\Models\CompanyPayout;
use App\Models\PersonalBankAccount;
use App\Models\Player;
use App\Support\SalaryWeek;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/* A Wednesday, so the week is not over yet. */
beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->travelTo('2026-12-30 12:00:00');
});

function salariedEmployee(Company $company, string $username, string $role = 'employee', ?string $percentage = null): Player
{
    $player = shopPlayer($username);
    $company->employees()->attach($player->uuid, ['role' => $role, 'salary_percentage' => $percentage]);

    return $player;
}

function checkingAccount(Player $player, string $balance = '0.00', string $type = 'checking'): PersonalBankAccount
{
    return PersonalBankAccount::query()->create([
        'player_uuid' => $player->uuid, 'type' => $type, 'name' => null, 'currency' => 'EUR', 'balance' => $balance,
    ]);
}

/** Sells for 10.00 and lets the customer pay. */
function paidSale(Company $company, string $amount = '10.00', ?Player $seller = null): void
{
    $product = $company->products()->first() ?? shopProduct($company, price: '10.00', stock: 100);
    $sale = sale($company, $product, 1, $seller);
    $payment = pinPayment($company, $amount, $seller);
    app(FinishSale::class)->pay($seller ?? seller($company), $company->id, $sale->id, $payment->id);
}

/** @return array<string, string> the earnings as `Name kind => amount` */
function earned(Company $company): array
{
    return $company->earnings()->with('player')->get()
        ->mapWithKeys(fn (CompanyEarning $row): array => ["{$row->player->username} {$row->kind->value}" => $row->amount])
        ->sortKeys()->all();
}

function paySalaries(Player $payer, Company $company, string $week = '2026-12-28', ?Player $player = null): int
{
    return app(PaySalaries::class)->handle($payer, $company->id, $week, $player?->uuid);
}

it('starts a week on Monday in Dutch time', function (string $utc, string $week) {
    $this->travelTo(CarbonImmutable::parse($utc, 'UTC'));
    expect(SalaryWeek::current())->toBe($week);
})->with([
    ['2026-12-30 12:00:00', '2026-12-28'],
    ['2027-01-03 22:59:59', '2026-12-28'],
    ['2027-01-03 23:00:00', '2027-01-04'],
    // Summer time.
    ['2027-07-04 21:59:59', '2027-06-28'],
    ['2027-07-04 22:00:00', '2027-07-05'],
]);

it('stores the salary and the tip of the seller when a sale is paid', function () {
    $company = shop();
    $sale = sale($company, shopProduct($company, price: '10.00'), 1);
    expect($company->earnings()->exists())->toBeFalse();
    app(FinishSale::class)->pay(seller($company), $company->id, $sale->id, pinPayment($company, '12.50')->id);

    expect(earned($company))->toBe(['Seller salary' => '1.50', 'Seller tip' => '2.50'])
        ->and($company->earnings()->pluck('week_start')->unique()->all())->toBe(['2026-12-28']);
    shopPage(seller($company), 'sale', $company, ['sale' => $sale->id])->assertSee(['€12.50', '€2.50']);

    // Another percentage does not change what is earned already.
    $company->update(['salary_percentage' => '50']);
    expect(earned($company))->toBe(['Seller salary' => '1.50', 'Seller tip' => '2.50']);
});

it('uses the own percentage and rounds half a cent up', function (string $percentage, array $earned) {
    $company = shop();
    $worker = salariedEmployee($company, 'Worker', percentage: $percentage);
    paidSale($company, seller: $worker);
    expect(earned($company))->toBe($earned);
})->with([
    ['0.00', []],
    ['0.04', []],
    ['0.05', ['Worker salary' => '0.01']],
    ['33.33', ['Worker salary' => '3.33']],
    ['100.00', ['Worker salary' => '10.00']],
]);

it('gives the owner and people who left no salary or tip', function () {
    $company = shop();
    paidSale($company, '15.00', $company->owner);

    $sale = sale($company, $company->products()->firstOrFail(), 1);
    $payment = pinPayment($company, '15.00');
    $company->employees()->detach(seller($company)->uuid);
    app(FinishSale::class)->pay($company->owner, $company->id, $sale->id, $payment->id);

    expect(earned($company))->toBe([]);
});

it('shares a tip and gives the rest to the seller', function () {
    $company = shop();
    $company->update(['tip_scheme' => 'shared', 'salary_percentage' => '0']);
    salariedEmployee($company, 'Manager', 'manager');
    salariedEmployee($company, 'Worker');
    paidSale($company, '11.00');
    expect(earned($company))->toBe(['Manager tip' => '0.33', 'Seller tip' => '0.34', 'Worker tip' => '0.33']);

    // The rest of a sale of the owner stays with the company.
    CompanyEarning::query()->delete();
    paidSale($company, '11.00', $company->owner);
    expect(earned($company))->toBe(['Manager tip' => '0.33', 'Seller tip' => '0.33', 'Worker tip' => '0.33']);
});

it('never uses a payment from before the sale', function () {
    $company = shop();
    $old = pinPayment($company, '100.00');
    $sale = sale($company, shopProduct($company, price: '10.00'), 1);

    shopPage(seller($company), 'sale', $company, ['sale' => $sale->id])->assertSee(__('dashboard.shop.waiting'))
        ->call('pay', $old->id)->assertHasErrors('sale');
    expect($sale->refresh()->status())->toBe('open')->and($company->earnings()->exists())->toBeFalse();
});

it('pays a finished week once and exactly', function () {
    $company = shop();
    $seller = seller($company);
    $worker = salariedEmployee($company, 'Worker');
    $account = checkingAccount($seller, '1.00');
    checkingAccount($seller, '7.00');
    checkingAccount($worker);
    paidSale($company, '12.00');
    paidSale($company);
    paidSale($company, seller: $worker);

    expect(fn () => paySalaries($company->owner, $company))
        ->toThrow(ValidationException::class, __('dashboard.salary.week_not_over'));
    $this->travelTo('2027-01-04 12:00:00');
    paidSale($company);

    expect(paySalaries($company->owner, $company, player: $seller))->toBe(1)
        ->and(paySalaries($company->owner, $company))->toBe(1);
    foreach ([null, $seller] as $player) {
        expect(fn () => paySalaries($company->owner, $company, player: $player))
            ->toThrow(ValidationException::class, __('dashboard.salary.nothing_to_pay'));
    }

    $main = $company->bankAccounts()->firstOrFail();
    expect($main->balance)->toBe('93.50')->and($account->refresh()->balance)->toBe('6.00')
        ->and(PersonalBankAccount::query()->orderBy('id')->pluck('balance')->all())->toBe(['6.00', '7.00', '1.50'])
        ->and($main->transactions()->where('type', 'transfer_out')->orderBy('id')->get()
            ->map->only('amount', 'balance_after', 'description', 'player_uuid')->all())->toBe([
                ['amount' => '5.00', 'balance_after' => '95.00', 'description' => 'Salary 2026-12-28: Seller', 'player_uuid' => $company->owner_player_uuid],
                ['amount' => '1.50', 'balance_after' => '93.50', 'description' => 'Salary 2026-12-28: Worker', 'player_uuid' => $company->owner_player_uuid],
            ])
        ->and($account->transactions()->sole()->only('type', 'amount', 'balance_after', 'description'))->toMatchArray([
            'amount' => '5.00', 'balance_after' => '6.00', 'description' => 'Salary 2026-12-28: Bakery',
        ])
        ->and(CompanyPayout::query()->orderBy('id')->pluck('amount')->all())->toBe(['5.00', '1.50'])
        // The sale of the new week waits.
        ->and($company->earnings()->whereNull('company_payout_id')->pluck('week_start')->all())->toBe(['2027-01-04']);
});

it('pays nobody when there is not enough money or an account is missing', function () {
    $company = shop();
    $worker = salariedEmployee($company, 'Worker');
    checkingAccount(seller($company));
    checkingAccount($worker, type: 'savings');
    paidSale($company);
    paidSale($company, seller: $worker);
    $this->travelTo('2027-01-04 12:00:00');
    $main = $company->bankAccounts()->firstOrFail();

    expect(fn () => paySalaries($company->owner, $company))
        ->toThrow(ValidationException::class, __('dashboard.salary.no_account', ['player' => 'Worker']));
    checkingAccount($worker);
    $main->update(['balance' => '2.99']);
    expect(fn () => paySalaries($company->owner, $company))
        ->toThrow(ValidationException::class, __('dashboard.salary.not_enough_money'));

    expect($main->refresh()->balance)->toBe('2.99')->and(CompanyPayout::query()->exists())->toBeFalse()
        ->and((float) PersonalBankAccount::query()->sum('balance'))->toBe(0.0)
        ->and(CompanyBankTransaction::query()->where('type', 'transfer_out')->exists())->toBeFalse();
    $main->update(['balance' => '3.00']);
    expect(paySalaries($company->owner, $company))->toBe(2)->and($main->refresh()->balance)->toBe('0.00');
});

it('only lets the owner and managers pay, also for someone who left', function () {
    $company = shop();
    $seller = seller($company);
    $manager = salariedEmployee($company, 'Manager', 'manager');
    checkingAccount($seller);
    paidSale($company);
    $this->travelTo('2027-01-04 12:00:00');
    expect(fn () => paySalaries($seller, $company))->toThrow(AuthorizationException::class);
    expect(fn () => paySalaries(shopPlayer('Stranger'), $company))->toThrow(AuthorizationException::class);

    $company->employees()->detach($seller->uuid);
    shopPage($manager, 'salaries', $company)->assertSee(['Seller', '€1.50'])->call('pay', '2026-12-28')
        ->assertHasNoErrors()->assertSee(__('dashboard.salary.paid_on', ['date' => '04-01-2027']))
        ->call('pay', '2026-12-28')->assertHasErrors('salary');
    expect(CompanyPayout::query()->sole()->paid_by_player_uuid)->toBe($manager->uuid);
});

it('stores a payout of the same week once in the database', function () {
    $company = shop();
    $row = ['player_uuid' => seller($company)->uuid, 'week_start' => '2026-12-28', 'amount' => '1.00'];
    $company->payouts()->create($row);
    expect(fn () => $company->payouts()->create($row))->toThrow(QueryException::class);
});

it('shows employees only what they earn themselves', function () {
    $company = shop();
    $worker = salariedEmployee($company, 'Worker', percentage: '77');
    paidSale($company, seller: $worker);
    paidSale($company, '10.40');

    shopPage(seller($company), 'salaries', $company)
        ->assertSee(['€1.50', '€0.40', '€1.90', __('dashboard.salary.running')])
        ->assertDontSee(['Worker', '€7.70', __('dashboard.salary.pay_all')]);
    // The week is not over, so there is nothing to click yet.
    shopPage($company->owner, 'salaries', $company)->assertSee(['Worker', '€7.70', '€1.90'])
        ->assertDontSee([__('dashboard.salary.pay_all'), __('dashboard.salary.own')]);

    $this->travelTo('2027-01-04 12:00:00');
    paidSale($company);
    shopPage($company->owner, 'salaries', $company)->assertViewHas('shownWeek', '2026-12-28')
        ->assertSee(__('dashboard.salary.pay_all'))->set('week', '2027-01-04')->assertViewHas('shownWeek', '2027-01-04')
        ->assertDontSee('Worker')->set('week', 'nonsense')->assertViewHas('shownWeek', '2026-12-28');
});

it('opens the pages only for those who may see them', function () {
    $company = shop();
    $outsider = shop('Garage', '22222222')->owner->accountLink->user;
    foreach (['salaries', 'settings'] as $page) {
        $this->actingAs($company->owner->accountLink->user)->get("/companies/{$company->id}/{$page}")->assertOk();
        $this->actingAs($outsider)->get("/companies/{$company->id}/{$page}")->assertNotFound();
    }
    $this->actingAs(seller($company)->accountLink->user)->get("/companies/{$company->id}/salaries")->assertOk()
        ->assertDontSee(route('companies.settings', $company->id));
    $this->get("/companies/{$company->id}/settings")->assertNotFound();
});

it('saves the percentages and the rule for tips', function () {
    $company = shop();
    $seller = seller($company);
    $worker = salariedEmployee($company, 'Worker', percentage: '20');
    $page = shopPage($company->owner, 'settings', $company)->assertSet('percentage', '15.00')
        ->assertSet("own.{$worker->uuid}", '20.00')->assertSet("own.{$seller->uuid}", '');

    foreach (['', '-1', '100.01', '1.005', 'x'] as $percentage) {
        $page->set('percentage', $percentage)->call('save')->assertHasErrors('percentage');
    }
    $page->set(['percentage' => '12,5', "own.{$seller->uuid}" => '101'])->call('save')->assertHasErrors("own.{$seller->uuid}");
    $page->set(["own.{$seller->uuid}" => '0', 'tipScheme' => 'everything'])->call('save')->assertHasErrors('tipScheme');
    $page->set(['tipScheme' => 'shared', "own.{$worker->uuid}" => ''])->call('save')->assertHasNoErrors();

    expect($company->refresh()->only('salary_percentage'))->toBe(['salary_percentage' => '12.50'])
        ->and($company->tip_scheme->value)->toBe('shared')
        ->and((float) seller($company)->pivot->salary_percentage)->toBe(0.0)
        ->and($company->employees()->find($worker->uuid)->pivot->salary_percentage)->toBeNull();
});

it('does not let managers raise their own salary', function () {
    $company = shop();
    $manager = salariedEmployee($company, 'Manager', 'manager');
    $own = fn (): mixed => $company->employees()->find($manager->uuid)->pivot->salary_percentage;

    shopPage($manager, 'settings', $company)->set("own.{$manager->uuid}", '100')->call('save')->assertHasNoErrors();
    expect($own())->toBeNull();
    // Also not with the percentage of the company.
    shopPage($manager, 'settings', $company)->set('percentage', '100')->call('save')->assertHasNoErrors();
    expect((float) $own())->toBe(15.0)->and($company->refresh()->salary_percentage)->toBe('100.00');
    shopPage($company->owner, 'settings', $company)->set("own.{$manager->uuid}", '30')->call('save')->assertHasNoErrors();
    expect((float) $own())->toBe(30.0);

    $company->employees()->updateExistingPivot($manager->uuid, ['role' => 'employee']);
    expect(fn () => app(SaveSalarySettings::class)
        ->handle($manager, $company->id, '1', TipScheme::Seller, []))->toThrow(AuthorizationException::class);
});

it('keeps a company open while there are unpaid salaries', function () {
    $company = shop();
    checkingAccount(seller($company));
    paidSale($company);
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    $page = Livewire::actingAs($staff)->test('pages::admin.companies.show', ['company' => $company->id]);
    $page->call('close')->assertHasErrors('company')->assertSee(__('dashboard.companies.has_salaries'));

    $this->travelTo('2027-01-04 12:00:00');
    paySalaries($company->owner, $company);
    $company->bankAccounts()->update(['balance' => 0]);
    $page->call('close')->assertHasNoErrors();
    expect($company->refresh()->closed_at)->not->toBeNull();
});

it('writes the week in words', function () {
    expect(SalaryWeek::label('2026-12-28'))->toContain('28-12-2026', '03-01-2027')
        ->and(CarbonImmutable::parse('2026-12-28')->isMonday())->toBeTrue();
});
