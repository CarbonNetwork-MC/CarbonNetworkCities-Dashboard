<?php

use App\Enums\ApplicationStatus;
use App\Enums\CompanyFunction;
use App\Enums\DashboardPermission;
use App\Enums\PlotType;
use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\Company;
use App\Models\CompanyApplication;
use App\Models\CompanyType;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemGroup;
use App\Models\Player;
use App\Models\Plot;
use App\Services\CitiesEvents;
use Database\Seeders\CompanyTypesSeeder;
use Database\Seeders\ItemCatalogSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/** A player with a store and 600 euros, who can apply for the type FOOD. */
function applicant(string $username = 'Baker', string $plot = 'AMS-001'): Player
{
    companyType(values: ['is_requestable' => true]);
    $player = shopPlayer($username);
    createPlot($plot)->update(['type' => PlotType::Store, 'owner_player_uuid' => $player->uuid]);
    $player->personalBankAccounts()->create(['type' => 'checking', 'currency' => 'EUR', 'balance' => '600.00']);

    return $player;
}

function applyPage(Player $player): Testable
{
    return Livewire::actingAs($player->accountLink->user)->test('pages::companies.apply');
}

function application(Player $player, ApplicationStatus $status = ApplicationStatus::Approved, string $name = 'Bakery'): CompanyApplication
{
    return $player->companyApplications()->create([
        'company_type_id' => companyType()->id, 'plot_id' => $player->ownedPlots()->firstOrFail()->id, 'name' => $name,
        'motivation' => 'Fresh bread', 'fee' => '500.00', 'status' => $status,
    ])->refresh();
}

/** The government building of the country of createPlot. */
function municipality(): Company
{
    $company = shop('City Hall', '99999999');
    $company->update([
        'company_type_id' => companyType('MUNICIPALITY', ['function' => CompanyFunction::Municipality])->id,
        'country_id' => Plot::query()->firstOrFail()->region->city->country_id,
    ]);

    return $company;
}

function reviewPage(CompanyApplication $application, DashboardPermission ...$permissions): Testable
{
    return Livewire::actingAs(shopStaff(...$permissions))
        ->test('pages::admin.applications.show', ['application' => $application->id]);
}

it('needs a permission for the types and the applications', function () {
    $application = application(applicant(), ApplicationStatus::Pending);
    $type = companyType();
    $this->actingAs(shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies)->refresh());
    $pages = [
        '/admin/company-types', '/admin/company-types/create', "/admin/company-types/{$type->id}",
        '/admin/applications', "/admin/applications/{$application->id}",
    ];
    foreach ($pages as $page) {
        $this->get($page)->assertForbidden();
    }
    Livewire::test('pages::admin.types.edit', ['type' => $type->id])->call('save')->assertForbidden();
    foreach (['approve', 'reject'] as $action) {
        Livewire::test('pages::admin.applications.show', ['application' => $application->id])->call($action)->assertForbidden();
    }
    expect($application->refresh()->status)->toBe(ApplicationStatus::Pending);

    auth()->user()->syncPermissions(DashboardPermission::ManageCompanyTypes, DashboardPermission::ReviewApplications);
    foreach ($pages as $page) {
        $this->get($page)->assertOk();
    }
});

it('creates and changes a type', function () {
    $this->mock(CitiesEvents::class)->shouldReceive('send')->twice()->withArgs(fn (string $type): bool => $type === 'COMPANIES_CHANGED');
    companyType();
    $category = shopItem()->category_id;
    $page = Livewire::actingAs(shopStaff(DashboardPermission::ManageCompanyTypes))->test('pages::admin.types.edit');
    $page->set(['code' => 'a b', 'name' => '', 'fee' => '-1', 'plotTypes' => []])->call('save')->assertHasErrors(['code', 'name', 'fee', 'plotTypes']);
    $page->set(['code' => 'food', 'name' => 'Pets', 'fee' => '12,50', 'plotTypes' => ['store', 'castle'], 'categories' => ['999']])
        ->call('save')->assertHasErrors(['plotTypes.1', 'categories.0']);
    $page->set(['plotTypes' => ['farm', 'store'], 'categories' => [(string) $category], 'isRequestable' => true])->call('save')->assertHasErrors('code');
    $page->set('code', 'pets')->call('save')->assertHasNoErrors()->assertRedirect(route('admin.types.index'));

    $type = CompanyType::query()->where('code', 'PETS')->sole();
    expect($type->only('name', 'function', 'fee', 'is_requestable', 'sells_everything', 'plot_types'))->toBe([
        'name' => 'Pets', 'function' => CompanyFunction::Regular, 'fee' => '12.50', 'is_requestable' => true,
        'sells_everything' => false, 'plot_types' => ['store', 'farm'],
    ])->and($type->categories->modelKeys())->toBe([$category]);

    $edit = Livewire::test('pages::admin.types.edit', ['type' => $type->id])->assertSet('name', 'Pets');
    $edit->call('save')->assertHasNoErrors();
    $edit->set(['name' => 'Pet shop', 'code' => 'OTHER'])->call('save')->assertHasNoErrors();
    expect($type->refresh()->only('code', 'name'))->toBe(['code' => 'PETS', 'name' => 'Pet shop'])
        ->and(AuditLog::query()->orderBy('id')->pluck('subject', 'action')->all())
        ->toBe(['company_type.created' => 'PETS', 'company_type.changed' => 'PETS']);
});

it('never lets players apply for a type that only staff register', function () {
    $bank = companyType('BANK', ['function' => CompanyFunction::Bank]);
    Livewire::actingAs(shopStaff(DashboardPermission::ManageCompanyTypes))->test('pages::admin.types.edit', ['type' => $bank->id])
        ->assertDontSee(__('dashboard.types.requestable'))->set('isRequestable', true)->call('save')->assertHasNoErrors();

    expect($bank->refresh()->is_requestable)->toBeFalse();
});

it('only adds products that fit the type', function () {
    $company = shop();
    $company->update(['company_type_id' => companyType()->id]);
    $bread = shopItem();
    companyType()->categories()->attach($bread->category_id);
    $tools = ItemCategory::query()->create(['internal_key' => 'tools', 'display_name' => 'Tools', 'icon_material' => 'STONE']);
    $hammer = Item::query()->create([
        'internal_id' => 'carbonnetwork:hammer', 'category_id' => $tools->id, 'display_name' => 'Hammer', 'material' => 'STONE',
    ]);
    $group = ItemGroup::query()->create(['name' => 'Mixed']);
    $group->items()->sync([$bread->id => ['base_price' => '1'], $hammer->id => ['base_price' => '2']]);
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageProducts);
    $page = Livewire::actingAs($staff)->test('pages::admin.companies.products', ['company' => $company->id])
        ->assertSee('Bread')->assertDontSee('Hammer');

    $page->set(['itemId' => (string) $hammer->id, 'basePrice' => '1'])->call('add')->assertHasErrors('itemId');
    $page->set('groupId', (string) $group->id)->call('addGroup')->assertHasNoErrors();
    expect($company->products()->pluck('item_id')->all())->toBe([$bread->id]);

    // Products from before a change of the type stay.
    companyType()->categories()->sync([$tools->id]);
    Livewire::test('pages::admin.companies.products', ['company' => $company->id])
        ->assertSee(['Bread', __('dashboard.types.does_not_fit')]);
    $company->update(['company_type_id' => wholesaleType()->id]);
    Livewire::test('pages::admin.companies.products', ['company' => $company->id])
        ->assertDontSee(__('dashboard.types.does_not_fit'))
        ->set(['itemId' => (string) $hammer->id, 'basePrice' => '1'])->call('add')->assertHasNoErrors();
});

it('sends one application at a time', function () {
    $player = applicant();
    $plot = $player->ownedPlots()->firstOrFail();
    createPlot('AMS-002')->update(['type' => PlotType::Store]);
    createPlot('AMS-003')->update(['owner_player_uuid' => $player->uuid]);
    companyType('BANK');
    shop('Taken');
    $page = applyPage($player)->assertSee('AMS-001')->assertSee('AMS-003')->assertDontSee('AMS-002')->assertDontSee('Bank</option>', false);
    $page->call('apply')->assertHasErrors(['type', 'plot', 'name', 'motivation']);
    $page->set(['type' => (string) companyType()->id, 'plot' => (string) $plot->id, 'name' => 'Bakery', 'motivation' => 'Fresh bread'])
        ->assertDontSee('AMS-003');

    foreach ([
        'plot' => [Plot::query()->where('code', 'AMS-002')->sole()->id, Plot::query()->where('code', 'AMS-003')->sole()->id, 999],
        'type' => [companyType('BANK')->id, 999],
        'name' => ['12345', 'Taken'],
    ] as $field => $values) {
        $right = $page->get($field);
        foreach ($values as $value) {
            $page->set($field, (string) $value)->call('apply')->assertHasErrors($field);
        }
        $page->set($field, $right);
    }
    expect(CompanyApplication::query()->exists())->toBeFalse();

    $page->call('apply')->assertHasNoErrors()->assertSee(__('dashboard.applications.statuses.pending'));
    expect($player->companyApplications()->sole()->only('name', 'fee', 'status', 'plot_id'))->toBe([
        'name' => 'Bakery', 'fee' => '500.00', 'status' => ApplicationStatus::Pending, 'plot_id' => $plot->id,
    ]);

    // The form is gone, but a second tab still has it.
    $page->set(['type' => (string) companyType()->id, 'plot' => (string) $plot->id, 'name' => 'Second', 'motivation' => 'More'])
        ->call('apply')->assertHasErrors('application');
    $other = applicant('Other', 'AMS-004');
    applyPage($other)->set([
        'type' => (string) companyType()->id, 'plot' => (string) $other->ownedPlots()->sole()->id, 'name' => 'Bakery', 'motivation' => 'Me too',
    ])->call('apply')->assertHasErrors('name');

    applyPage($player)->call('withdraw', $player->companyApplications()->sole()->id)->assertDontSee(__('dashboard.applications.yours'))
        ->set(['type' => (string) companyType()->id, 'plot' => (string) $plot->id, 'name' => 'Bakery', 'motivation' => 'Again'])
        ->call('apply')->assertHasNoErrors();
    expect($player->companyApplications()->orderBy('id')->get()->map->status->all())->toBe([ApplicationStatus::Withdrawn, ApplicationStatus::Pending]);
});

it('approves an application and tells the player', function () {
    $application = application(applicant(), ApplicationStatus::Pending);
    $this->mock(CitiesEvents::class)->shouldReceive('send')->once()->with('APPLICATION_REVIEWED', $application->id);
    $page = reviewPage($application, DashboardPermission::ReviewApplications)->assertSee(['Baker', 'Fresh bread', 'AMS-001', 'Netherlands']);
    $page->call('approve')->assertHasNoErrors()->assertDontSee(__('dashboard.applications.approve_help'));
    // Someone else can still have the page open.
    $page->set('reason', 'Too late')->call('reject')->assertHasErrors('application');

    expect($application->refresh()->only('status', 'reason', 'reviewed_by_user_uuid'))->toBe([
        'status' => ApplicationStatus::Approved, 'reason' => null, 'reviewed_by_user_uuid' => auth()->id(),
    ])->and(AuditLog::query()->sole()->only('action', 'player_uuid'))
        ->toBe(['action' => 'company_application.approved', 'player_uuid' => $application->player_uuid]);
});

it('rejects an application with a reason that the player sees', function () {
    $player = applicant();
    $application = application($player, ApplicationStatus::Pending);
    $page = reviewPage($application, DashboardPermission::ReviewApplications);
    $page->set('reason', ' ')->call('reject')->assertHasErrors('reason');
    $page->set('reason', 'Too many bakeries')->call('reject')->assertHasNoErrors();

    expect($application->refresh()->status)->toBe(ApplicationStatus::Rejected);
    applyPage($player)->assertSee(['Too many bakeries', __('dashboard.applications.send')])
        ->call('pay', $application->id)->assertHasErrors('application');
    expect(Company::query()->exists())->toBeFalse();
});

it('registers the company after the payment', function () {
    $player = applicant();
    $application = application($player);
    $municipality = municipality();
    $this->mock(CitiesEvents::class)->shouldReceive('send')->once()->withArgs(fn (string $type): bool => $type === 'COMPANIES_CHANGED');
    $account = $player->personalBankAccounts()->sole();
    $page = applyPage($player)->assertSee('500.00')->set('account', (string) $account->id)->call('pay', $application->id)->assertHasNoErrors();

    $company = Company::query()->where('name', 'Bakery')->sole();
    $page->assertRedirect(route('companies.show', $company->id));
    expect($company->only('owner_player_uuid', 'company_type_id', 'country_id'))->toBe([
        'owner_player_uuid' => $player->uuid, 'company_type_id' => companyType()->id, 'country_id' => $municipality->country_id,
    ])
        ->and($company->bankAccounts()->sole()->only('name', 'balance'))->toBe(['name' => 'Main', 'balance' => '0.00'])
        ->and($company->history()->sole()->action->value)->toBe('registered')
        ->and(Plot::query()->sole()->only('owner_player_uuid', 'owner_company_id'))->toBe(['owner_player_uuid' => null, 'owner_company_id' => $company->id])
        ->and($application->refresh()->only('status', 'company_id'))->toBe(['status' => ApplicationStatus::Registered, 'company_id' => $company->id])
        ->and($account->refresh()->balance)->toBe('100.00')
        ->and($account->transactions()->sole()->only('amount', 'balance_after'))->toBe(['amount' => '500.00', 'balance_after' => '100.00'])
        ->and($municipality->bankAccounts()->sole()->balance)->toBe('600.00')
        ->and($municipality->bankAccounts()->sole()->transactions()->sole()->player_uuid)->toBe($player->uuid);

    applyPage($player)->call('pay', $application->id)->assertHasErrors('application');
    expect($account->refresh()->balance)->toBe('100.00');
});

it('registers without a municipality or a fee', function (string $fee, string $balance) {
    $player = applicant();
    $application = application($player);
    $application->update(['fee' => $fee]);
    applyPage($player)->set('account', $fee === '0.00' ? '' : (string) $player->personalBankAccounts()->sole()->id)
        ->call('pay', $application->id)->assertHasNoErrors();

    expect(Company::query()->sole()->name)->toBe('Bakery')
        ->and($player->personalBankAccounts()->sole()->balance)->toBe($balance);
})->with([['500.00', '100.00'], ['0.00', '600.00']]);

it('changes nothing when the payment is not possible', function (Closure $change, string $field) {
    $player = applicant();
    $application = application($player);
    $account = $player->personalBankAccounts()->sole();
    $account = $change($player, $application) ?? $account->id;
    applyPage($player)->set('account', (string) $account)->call('pay', $application->id)->assertHasErrors($field);

    expect(Company::query()->where('name', 'Bakery')->where('coc_number', '!=', '11111111')->exists())->toBeFalse()
        ->and($application->refresh()->status)->toBe(ApplicationStatus::Approved)
        ->and(Plot::query()->whereNotNull('owner_company_id')->exists())->toBeFalse()
        ->and(BankTransaction::query()->exists())->toBeFalse();
})->with([
    'not enough money' => [function ($player) {
        $player->personalBankAccounts()->update(['balance' => '499.99']);
    }, 'account'],
    'no account' => [fn () => '', 'account'],
    'the account of someone else' => [fn () => applicant('Rich', 'AMS-009')->personalBankAccounts()->sole()->id, 'account'],
    'a sold plot' => [function ($player) {
        $player->ownedPlots()->update(['owner_player_uuid' => null]);
    }, 'plot'],
    'a deleted plot' => [function ($player) {
        $player->ownedPlots()->delete();
    }, 'plot'],
    'another kind of plot' => [function ($player) {
        $player->ownedPlots()->update(['type' => 'house']);
    }, 'plot'],
    'a name that was taken' => [function () {
        shop();
    }, 'name'],
]);

it('keeps an application private', function () {
    $application = application(applicant());
    $other = applicant('Other', 'AMS-002');
    foreach (['pay', 'withdraw'] as $action) {
        applyPage($other)->assertDontSee('Fresh bread')->call($action, $application->id)->assertForbidden();
    }

    expect($application->refresh()->status)->toBe(ApplicationStatus::Approved);
});

it('allows one municipality in a country', function () {
    createPlot()->update(['type' => PlotType::Store]);
    $municipality = municipality();
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    $values = ['name' => 'Second Hall', 'ownerName' => 'Clerk', 'plot' => 'AMS-001'];
    Livewire::actingAs($staff)->test('pages::admin.companies.create')
        ->set([...$values, 'type' => (string) $municipality->company_type_id])->call('save')->assertHasErrors('type');
    $shop = shop();
    $page = Livewire::test('pages::admin.companies.show', ['company' => $shop->id])->assertSee(__('dashboard.types.no_type'))
        ->call('setType')->assertHasErrors(['type', 'country']);
    $page->set(['type' => (string) $municipality->company_type_id, 'country' => (string) $municipality->country_id])
        ->call('setType')->assertHasErrors('type');
    expect($shop->refresh()->company_type_id)->toBeNull();

    // It can keep its own type, and a closed one makes room.
    Livewire::test('pages::admin.companies.show', ['company' => $municipality->id])->call('setType')->assertHasNoErrors();
    $municipality->update(['closed_at' => now()]);
    $page->call('setType')->assertHasNoErrors();
    expect($shop->refresh()->company_type_id)->toBe($municipality->company_type_id);
});

it('adds the standard types once and keeps changes', function () {
    $this->seed([ItemCatalogSeeder::class, CompanyTypesSeeder::class]);
    companyType()->update(['fee' => '750.00']);
    companyType()->categories()->detach();
    $this->seed(CompanyTypesSeeder::class);

    expect(CompanyType::query()->count())->toBe(20)
        ->and(CompanyType::query()->where('is_requestable', true)->orderBy('code')->pluck('code')->all())
        ->toBe(['CLOTH', 'FOOD', 'HOLDING', 'JEWEL', 'LIQO', 'PHAR', 'SUPER', 'TOOL', 'UNIQ'])
        ->and(companyType()->fee)->toBe('750.00')->and(companyType()->categories()->exists())->toBeFalse()
        ->and(companyType('SUPER')->categories()->pluck('internal_key')->all())->toBe(['food']);
});

it('converts wholesalers and fills the country of existing companies', function () {
    // A separate database, because SQLite cannot rebuild a table that is in use during the transaction of a test.
    $default = DB::getDefaultConnection();
    config(['database.connections.fresh' => [...config('database.connections.sqlite'), 'database' => ':memory:']]);
    DB::setDefaultConnection('fresh');
    try {
        $this->artisan('migrate')->assertSuccessful();
        $migration = require database_path('migrations/2026_12_31_000035_create_company_types_tables.php');
        createPlot();
        $mill = shop('Mill', '22222222');
        $mill->update(['company_type_id' => wholesaleType()->id]);
        $bakery = shop();
        Plot::query()->sole()->update(['owner_company_id' => $bakery->id]);

        $migration->down();
        expect(Schema::hasTable('company_types'))->toBeFalse()
            ->and(DB::table('companies')->where('is_wholesaler', true)->pluck('name')->all())->toBe(['Mill']);

        $migration->up();
        expect(Schema::hasColumn('companies', 'is_wholesaler'))->toBeFalse()
            ->and($mill->refresh()->isWholesaler())->toBeTrue()->and($mill->country_id)->toBeNull()
            ->and($bakery->refresh()->company_type_id)->toBeNull()->and($bakery->country?->name)->toBe('Netherlands')
            ->and(CompanyType::query()->pluck('code')->all())->toBe(['WHOLESALE']);
    } finally {
        DB::setDefaultConnection($default);
    }
});
