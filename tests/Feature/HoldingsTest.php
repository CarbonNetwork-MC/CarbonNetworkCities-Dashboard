<?php

use App\Actions\Companies\ApplyForCompany;
use App\Actions\Companies\ChangeHolding;
use App\Actions\Companies\CloseCompany;
use App\Actions\Companies\FinishApplication;
use App\Actions\Companies\RegisterCompany;
use App\Actions\Companies\SetCompanyOwner;
use App\Actions\Companies\SetCompanyType;
use App\Actions\Salaries\StoreEarnings;
use App\Actions\Wholesale\ChangeOrder;
use App\Enums\ApplicationStatus;
use App\Enums\CompanyFunction;
use App\Enums\DashboardPermission;
use App\Enums\PlotType;
use App\Models\Company;
use App\Models\CompanyEarning;
use App\Models\CompanyType;
use App\Models\Player;
use App\Models\WholesaleOrder;
use App\Services\CitiesEvents;
use App\Support\HoldingOverview;
use Database\Seeders\CompanyTypesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function holdingType(): CompanyType
{
    return companyType('HOLDING', ['function' => CompanyFunction::Holding, 'is_requestable' => true, 'plot_types' => ['office']]);
}

/**
 * The CEO "Boss" owns the holding "Group" and the companies "Bakery" and "Butcher", of which only the bakery is in the
 * holding. The CFO is "Finance", and "Clerk2" is an employee of the holding.
 *
 * @return array{Company, Company, Company} the holding, the bakery and the butcher
 */
function holding(): array
{
    $bakery = shop();
    $butcher = shop('Butcher', '22222222');
    $butcher->update(['owner_player_uuid' => $bakery->owner_player_uuid]);
    $holding = Company::query()->create([
        'coc_number' => '33333333', 'name' => 'Group', 'owner_player_uuid' => $bakery->owner_player_uuid,
        'company_type_id' => holdingType()->id,
    ]);
    $holding->employees()->attach(shopPlayer('Finance')->uuid, ['role' => 'manager']);
    $holding->employees()->attach(shopPlayer('Clerk2')->uuid, ['role' => 'employee']);
    $holding->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR', 'balance' => '50.00']);
    $bakery->update(['holding_company_id' => $holding->id]);

    return [$holding->refresh(), $bakery->refresh(), $butcher->refresh()];
}

function named(string $username): Player
{
    return Player::query()->where('username', $username)->sole();
}

it('needs two other companies for a holding, also when paying', function () {
    $bakery = shop();
    $boss = $bakery->owner;
    $plot = createPlot();
    $plot->update(['type' => PlotType::Office, 'owner_player_uuid' => $boss->uuid]);
    $apply = fn () => app(ApplyForCompany::class)->handle($boss, 'Group', holdingType()->id, $plot->id, 'Together');

    expect($apply)->toThrow(ValidationException::class);
    // A municipality and a closed company do not count.
    $butcher = shop('Butcher', '22222222');
    $butcher->update(['owner_player_uuid' => $boss->uuid, 'closed_at' => now()]);
    expect($apply)->toThrow(ValidationException::class);
    $butcher->update(['closed_at' => null, 'company_type_id' => companyType('MUNICIPALITY', ['function' => CompanyFunction::Municipality])->id]);
    expect($apply)->toThrow(ValidationException::class);
    $butcher->update(['company_type_id' => wholesaleType()->id]);

    $application = $apply();
    $application->update(['status' => ApplicationStatus::Approved, 'fee' => '0']);
    $butcher->update(['closed_at' => now()]);
    $pay = fn (): Company => app(FinishApplication::class)->pay($boss, $application->id, null);
    expect($pay)->toThrow(ValidationException::class);
    $butcher->update(['closed_at' => null]);

    $holding = $pay();
    expect($holding->isHolding())->toBeTrue()
        ->and($plot->refresh()->owner_company_id)->toBe($holding->id)
        ->and($holding->subsidiaries()->count())->toBe(0);
});

it('has the same rule when staff register a holding', function () {
    $boss = shop()->owner;
    createPlot()->update(['type' => PlotType::Office]);
    $register = fn (): Company => app(RegisterCompany::class)->handle(shopPlayer('Clerk')->accountLink->user, 'Group', $boss->username, holdingType()->id, 'AMS-001');

    expect($register)->toThrow(ValidationException::class);
    $this->assertDatabaseMissing('companies', ['name' => 'Group']);
});

it('lets only the owner add and remove own companies', function () {
    [$holding, $bakery, $butcher] = holding();
    $other = shop('Florist', '44444444');
    $this->mock(CitiesEvents::class)->shouldReceive('send')->twice()->with('COMPANIES_CHANGED', $butcher->id);
    $page = shopPage(named('Boss'), 'holding', $holding)->assertSee(['Bakery', 'Butcher'])->assertDontSee('Florist');

    foreach ([$other->id, $bakery->id, $holding->id, 999] as $id) {
        $page->set('companyId', (string) $id)->call('add')->assertHasErrors('companyId');
    }
    $page->set('companyId', (string) $butcher->id)->call('add')->assertHasNoErrors();
    expect($butcher->refresh()->holding_company_id)->toBe($holding->id);
    $page->call('remove', $butcher->id)->assertHasNoErrors();
    expect($butcher->refresh()->holding_company_id)->toBeNull()
        ->and($butcher->history()->orderBy('id')->get()->pluck('action.value')->all())->toBe(['holding_joined', 'holding_left'])
        ->and($butcher->history()->firstOrFail()->actor_player_uuid)->toBe(named('Boss')->uuid);

    $change = app(ChangeHolding::class);
    expect(fn () => $change->add(named('Finance'), $holding->id, $butcher->id))->toThrow(AuthorizationException::class)
        ->and(fn () => $change->remove(named('Finance'), $holding->id, $bakery->id))->toThrow(AuthorizationException::class)
        ->and(fn () => $change->add(named('Boss'), $bakery->id, $butcher->id))->toThrow(AuthorizationException::class)
        ->and(fn () => $change->remove(named('Boss'), $holding->id, $other->id))->toThrow(ModelNotFoundException::class)
        ->and($bakery->refresh()->holding_company_id)->toBe($holding->id);
});

it('shows the overview to the CEO and CFO only', function () {
    [$holding, $bakery] = holding();
    shopPage(named('Boss'), 'holding', $holding)->assertOk()->assertSee(__('dashboard.holding.add_title'));
    shopPage(named('Finance'), 'holding', $holding)->assertOk()->assertSee('Bakery')->assertDontSee(__('dashboard.holding.add_title'));
    foreach (['Clerk2', 'Seller'] as $username) {
        $this->actingAs(named($username)->accountLink->user)->get("/companies/{$holding->id}/holding")->assertNotFound();
    }
    $this->actingAs(named('Boss')->accountLink->user)->get("/companies/{$bakery->id}/holding")->assertNotFound();
});

it('makes the CFO a manager in the companies of the holding', function () {
    [$holding, $bakery, $butcher] = holding();
    $cfo = named('Finance');

    expect($bakery->roleOf($cfo))->toBe('manager')
        ->and($butcher->roleOf($cfo))->toBeNull()
        ->and($bakery->roleOf(named('Clerk2')))->toBeNull()
        ->and(Company::query()->managedBy($cfo)->orderBy('id')->pluck('id')->all())->toBe([$bakery->id, $holding->id])
        ->and(Company::query()->workedAtBy($cfo)->orderBy('id')->pluck('id')->all())->toBe([$bakery->id, $holding->id])
        ->and(Company::query()->workedAtBy(named('Clerk2'))->pluck('id')->all())->toBe([$holding->id])
        ->and(array_keys(ChangeOrder::collectors(new WholesaleOrder, $bakery)))->toBe([$bakery->owner_player_uuid, $cfo->uuid]);

    // The highest of both roles counts.
    $bakery->employees()->attach($cfo->uuid, ['role' => 'employee']);
    expect($bakery->refresh()->roleOf($cfo))->toBe('manager');
    $bakery->employees()->detach($cfo->uuid);

    $product = shopProduct($bakery);
    foreach (['show', 'settings', 'stock', 'products', 'orders', 'salaries'] as $page) {
        shopPage($cfo, $page, $bakery->refresh())->assertOk();
    }
    shopPage($cfo, 'product', $bakery, ['product' => $product->id])->assertOk();
    $this->actingAs($cfo->accountLink->user);
    $this->get("/companies/{$bakery->id}")->assertOk()->assertSee(__('dashboard.companies.accounts'));
    $this->get("/companies/{$butcher->id}")->assertNotFound();
    $this->get('/companies')->assertOk()->assertSee(['Bakery', 'CFO'])->assertDontSee('Butcher');
    $this->actingAs(named('Clerk2')->accountLink->user)->get("/companies/{$bakery->id}")->assertNotFound();

    $holding->employees()->detach($cfo->uuid);
    $this->actingAs($cfo->accountLink->user)->get("/companies/{$bakery->id}")->assertNotFound();
});

it('pays the CFO no salary or tips', function () {
    [, $bakery] = holding();
    $bakery->update(['tip_scheme' => 'shared']);
    $sale = sale($bakery, shopProduct($bakery), player: named('Finance'));
    StoreEarnings::handle($bakery, $sale, pinPayment($bakery, '7.00', named('Finance')));

    expect(CompanyEarning::query()->pluck('player_uuid')->unique()->all())->toBe([seller($bakery)->uuid]);
});

it('releases the companies when something gets another owner, closes or changes type', function (Closure $change, bool $isReleased) {
    [$holding, $bakery] = holding();
    $holding->bankAccounts()->update(['balance' => '0']);
    $bakery->bankAccounts()->update(['balance' => '0']);
    $change(shopPlayer('Clerk')->accountLink->user, $holding, $bakery);

    expect($bakery->refresh()->holding_company_id)->toBe($isReleased ? null : $holding->id)
        ->and($bakery->history()->where('action', 'holding_left')->exists())->toBe($isReleased);
})->with([
    'owner of the company' => [fn ($user, $holding, $bakery) => app(SetCompanyOwner::class)->handle($user, $bakery->id, 'Seller'), true],
    'owner of the holding' => [fn ($user, $holding, $bakery) => app(SetCompanyOwner::class)->handle($user, $holding->id, 'Seller'), true],
    'company closed' => [fn ($user, $holding, $bakery) => app(CloseCompany::class)->handle($user, $bakery->id), true],
    'holding closed' => [fn ($user, $holding, $bakery) => app(CloseCompany::class)->handle($user, $holding->id), true],
    'bank' => [fn ($user, $holding, $bakery) => app(SetCompanyType::class)->handle(
        $user, $bakery->id, companyType('BANK', ['function' => CompanyFunction::Bank])->id, createPlot()->region->city->country_id,
    ), true],
    'wholesaler' => [fn ($user, $holding, $bakery) => app(SetCompanyType::class)->handle(
        $user, $bakery->id, wholesaleType()->id, createPlot()->region->city->country_id,
    ), false],
]);

it('never turns a company into a holding or back', function () {
    [$holding, $bakery] = holding();
    $user = shopPlayer('Clerk')->accountLink->user;
    $country = createPlot()->region->city->country_id;
    $set = fn (Company $company, CompanyType $type): bool => app(SetCompanyType::class)->handle($user, $company->id, $type->id, $country);

    expect(fn (): bool => $set($bakery, holdingType()))->toThrow(ValidationException::class)
        ->and(fn (): bool => $set($holding, companyType()))->toThrow(ValidationException::class)
        // Only the country changes.
        ->and($set($holding, holdingType()))->toBeTrue();
});

it('adds everything up and counts an order between two of its companies once', function () {
    [$holding, $bakery, $butcher] = holding();
    $butcher->update(['holding_company_id' => $holding->id]);
    shopProduct($bakery, stock: 0);
    sale($bakery, shopProduct($bakery, 'Cake', '12.35'), 1)->update(['paid_at' => now()]);
    sale($bakery, $bakery->products()->where('stock', '>', 0)->firstOrFail(), 1)->update(['paid_at' => now()->subDays(8)]);
    $bakery->earnings()->create([
        'company_sale_id' => $bakery->sales()->firstOrFail()->id, 'player_uuid' => seller($bakery)->uuid, 'kind' => 'salary',
        'amount' => '1.85', 'week_start' => now()->startOfWeek(),
    ]);
    WholesaleOrder::query()->create([
        'wholesaler_company_id' => $butcher->id, 'buyer_company_id' => $bakery->id, 'total' => '5.00',
        'request_id' => (string) Str::uuid(),
        'ordered_by_player_uuid' => $bakery->owner_player_uuid,
    ]);

    $overview = HoldingOverview::of($holding);
    $rows = collect($overview['companies'])->keyBy(fn (array $row): string => $row['company']->name)
        ->map(fn (array $row): array => array_diff_key($row, ['company' => true]))->all();
    expect($rows)->toBe([
        'Group' => ['balance' => '50.00', 'revenue' => '0.00', 'stock' => 0, 'orders' => 0, 'salaries' => '0.00'],
        'Bakery' => ['balance' => '100.00', 'revenue' => '12.35', 'stock' => 1, 'orders' => 1, 'salaries' => '1.85'],
        'Butcher' => ['balance' => '100.00', 'revenue' => '0.00', 'stock' => 0, 'orders' => 1, 'salaries' => '0.00'],
    ])->and($overview['total'])->toBe(['balance' => '250.00', 'revenue' => '12.35', 'stock' => 1, 'orders' => 1, 'salaries' => '1.85']);
});

it('hides the shop on the page of a holding', function () {
    [$holding, $bakery] = holding();
    $this->actingAs(named('Boss')->accountLink->user);
    $this->get("/companies/{$holding->id}")->assertOk()->assertSee(['CEO', 'CFO', __('dashboard.holding.title')])
        ->assertDontSee([__('dashboard.shop.new_sale'), __('dashboard.shop.products')]);
    $this->get("/companies/{$bakery->id}")->assertOk()->assertSee([__('dashboard.holding.part_of'), __('dashboard.shop.new_sale')]);
    expect(holdingType()->fill(['sells_everything' => true])->sells(shopItem()))->toBeFalse();
});

it('has a type for holdings that players can apply for', function () {
    $this->seed(CompanyTypesSeeder::class);
    $type = CompanyType::query()->where('code', 'HOLDING')->sole();
    expect($type->only('function', 'is_requestable', 'plot_types'))
        ->toBe(['function' => CompanyFunction::Holding, 'is_requestable' => true, 'plot_types' => ['office']]);

    Livewire::actingAs(shopStaff(DashboardPermission::ManageCompanyTypes))->test('pages::admin.types.edit', ['type' => $type->id])
        ->assertSee(__('dashboard.types.requestable'))->assertDontSee(__('dashboard.types.sells_everything'))
        ->set('fee', '750')->call('save')->assertHasNoErrors();
    expect($type->refresh()->only('fee', 'is_requestable'))->toBe(['fee' => '750.00', 'is_requestable' => true]);
});
