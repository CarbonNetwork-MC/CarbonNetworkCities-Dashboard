<?php

use App\Enums\CompanyAction;
use App\Enums\DashboardPermission;
use App\Models\Company;
use App\Models\CompanyHistory;
use App\Models\Player;
use App\Models\User;
use App\Services\CitiesEvents;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function worker(string $username, bool $linked = false): Player
{
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username]);
    if ($linked) {
        $player->accountLink()->create(['user_uuid' => User::factory()->create()->uuid]);
    }

    return $player;
}

function companyStaff(DashboardPermission ...$permissions): User
{
    return worker('Clerk', linked: true)->accountLink->user->givePermissionTo($permissions);
}

function registeredCompany(?Player $owner = null, string $name = 'Bakery', string $number = '11111111'): Company
{
    $company = Company::query()->create([
        'coc_number' => $number, 'name' => $name, 'owner_player_uuid' => ($owner ?? worker("Owner{$number}"))->uuid,
    ]);
    $company->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR']);

    return $company;
}

function companyPage(Company $company, User $staff): Testable
{
    return Livewire::actingAs($staff)->test('pages::admin.companies.show', ['company' => $company->id]);
}

function expectCompaniesChanged(int $times): void
{
    test()->mock(CitiesEvents::class)->shouldReceive('send')->times($times)
        ->withArgs(fn (string $type): bool => $type === 'COMPANIES_CHANGED');
}

/** @return list<string|null> the action, player, role and actor of the newest change */
function lastCompanyChange(): array
{
    $row = CompanyHistory::query()->orderByDesc('id')->firstOrFail();

    return [$row->action->value, $row->player?->username, $row->role?->value, $row->actor?->username];
}

it('needs a permission for every page and action', function () {
    $company = registeredCompany();
    $employee = worker('Baker');
    $company->employees()->attach($employee->uuid, ['role' => 'employee']);
    $staff = companyStaff(DashboardPermission::ViewPlayers);
    foreach (['/admin/companies', '/admin/companies/create', "/admin/companies/{$company->id}"] as $page) {
        $this->actingAs($staff)->get($page)->assertForbidden();
    }

    expectCompaniesChanged(0);
    $staff->syncPermissions(DashboardPermission::ViewCompanies);
    $this->get('/admin/companies')->assertOk()->assertSee('Bakery')->assertDontSee(__('dashboard.companies.create'));
    $this->get('/admin/companies/create')->assertForbidden();
    companyPage($company, $staff)->assertOk()->assertSee('Baker')
        ->assertDontSee([__('dashboard.companies.set_owner'), __('dashboard.companies.accounts'), __('dashboard.companies.fire_confirm')]);
    $actions = [['setType'], ['setOwner'], ['close'], ['hire'], ['fire', $employee->uuid], ['setRole', $employee->uuid, 'manager']];
    foreach ($actions as $action) {
        companyPage($company, $staff)->call(...$action)->assertForbidden();
    }

    // The municipality can have the one job without the other.
    $staff->syncPermissions(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    companyPage($company, $staff)->call('hire')->assertForbidden();
    $staff->syncPermissions(DashboardPermission::ViewCompanies, DashboardPermission::ManageEmployees);
    companyPage($company, $staff)->call('close')->assertForbidden();
});

it('registers a company for a player', function () {
    $owner = worker('Owner');
    $staff = companyStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    registeredCompany(name: 'Taken')->update(['closed_at' => now()]);
    expectCompaniesChanged(1);
    $plot = createPlot();
    $plot->update(['type' => 'store']);
    $page = Livewire::actingAs($staff)->test('pages::admin.companies.create')
        ->set(['type' => (string) companyType()->id, 'plot' => 'ams-001']);

    foreach (['', '12345', '<b>Shop', str_repeat('a', 51), 'Taken'] as $name) {
        $page->set(['name' => $name, 'ownerName' => 'Owner'])->call('save')->assertHasErrors('name');
    }
    $page->set(['name' => 'Bakery', 'ownerName' => 'Nobody'])->call('save')->assertHasErrors('ownerName');
    $page->set(['name' => 'Bakery', 'ownerName' => 'Owner', 'plot' => 'AMS-999'])->call('save')->assertHasErrors('plot');
    $plot->update(['owner_player_uuid' => worker('Neighbour')->uuid]);
    $page->set('plot', 'AMS-001')->call('save')->assertHasErrors('plot');
    $plot->update(['owner_player_uuid' => null, 'type' => 'house']);
    $page->call('save')->assertHasErrors('plot');
    $plot->update(['type' => 'store']);
    expect(Company::query()->count())->toBe(1);

    $page->set(['name' => ' Bakery 24/7 ', 'ownerName' => 'Owner'])->call('save')->assertHasNoErrors();
    $company = Company::query()->where('name', 'Bakery 24/7')->firstOrFail();
    $page->assertRedirect("/admin/companies/{$company->id}");
    expect($company->coc_number)->toMatch('/^[1-9]\d{7}$/')
        ->and($company->owner_player_uuid)->toBe($owner->uuid)
        ->and($company->type?->code)->toBe('FOOD')->and($company->country?->name)->toBe('Netherlands')
        ->and($plot->refresh()->owner_company_id)->toBe($company->id)
        ->and($company->bankAccounts()->get(['name', 'currency', 'balance'])->toArray())
        ->toBe([['name' => 'Main', 'currency' => 'EUR', 'balance' => '0.00']])
        ->and(lastCompanyChange())->toBe(['registered', 'Owner', null, 'Clerk']);
});

it('changes who works at a company', function () {
    $company = registeredCompany();
    $baker = worker('Baker');
    $plot = createPlot();
    $plot->update(['owner_company_id' => $company->id]);
    $plot->members()->attach($baker->uuid);
    $staff = companyStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageEmployees);
    expectCompaniesChanged(3);
    $page = companyPage($company, $staff);

    foreach (['Nobody', $company->owner->username, ''] as $name) {
        $page->set('employeeName', $name)->call('hire')->assertHasErrors('employeeName');
    }
    $page->set(['employeeName' => 'Baker', 'role' => 'owner'])->call('hire')->assertHasErrors('role');
    $page->set(['employeeName' => 'Baker', 'role' => 'employee'])->call('hire')->assertHasNoErrors();
    expect(lastCompanyChange())->toBe(['hired', 'Baker', 'employee', 'Clerk']);
    $page->set('employeeName', 'Baker')->call('hire')->assertHasErrors('employeeName');

    $page->call('setRole', $baker->uuid, 'manager')->call('setRole', $baker->uuid, 'manager');
    expect($company->fresh()->roleOf($baker))->toBe('manager')
        ->and(lastCompanyChange())->toBe(['role_changed', 'Baker', 'manager', 'Clerk']);

    $page->call('fire', $baker->uuid)->call('fire', $baker->uuid);
    expect($company->fresh()->roleOf($baker))->toBeNull()
        ->and($plot->members()->count())->toBe(0)
        ->and(lastCompanyChange())->toBe(['fired', 'Baker', 'manager', 'Clerk'])
        ->and(CompanyHistory::query()->count())->toBe(3);
});

it('gives a company to another player', function () {
    $owner = worker('Founder');
    $company = registeredCompany($owner);
    $baker = worker('Baker');
    $company->employees()->attach($baker->uuid, ['role' => 'employee']);
    $plot = createPlot();
    $plot->update(['owner_company_id' => $company->id]);
    $plot->members()->attach($owner->uuid);
    $staff = companyStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    expectCompaniesChanged(1);
    $page = companyPage($company, $staff);

    $page->set('ownerName', 'Nobody')->call('setOwner')->assertHasErrors('ownerName');
    $page->set('ownerName', 'Baker')->call('setOwner')->assertHasNoErrors();
    $page->set('ownerName', 'Baker')->call('setOwner')->assertHasNoErrors();
    expect($company->refresh()->owner_player_uuid)->toBe($baker->uuid)
        ->and($company->employees()->count())->toBe(0)
        ->and($plot->members()->count())->toBe(0)
        ->and(CompanyHistory::query()->count())->toBe(1)
        ->and(lastCompanyChange())->toBe(['owner_changed', 'Baker', null, 'Clerk']);
});

it('only closes a company without plots and money', function () {
    $company = registeredCompany();
    $company->employees()->attach(worker('Baker')->uuid, ['role' => 'manager']);
    $plot = createPlot();
    $plot->update(['owner_company_id' => $company->id]);
    $account = $company->bankAccounts()->firstOrFail();
    $account->update(['balance' => '0.01']);
    $staff = companyStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies, DashboardPermission::ManageEmployees);
    expectCompaniesChanged(1);
    $page = companyPage($company, $staff);

    $page->call('close')->assertHasErrors('company')->assertSee(__('dashboard.companies.has_plots'));
    $plot->update(['owner_company_id' => null]);
    $page->call('close')->assertHasErrors('company')->assertSee(__('dashboard.companies.has_money'));
    $account->update(['balance' => 0]);
    $page->call('close')->assertHasNoErrors();
    expect($company->refresh()->closed_at)->not->toBeNull()->and($company->employees()->count())->toBe(0)
        ->and(CompanyHistory::query()->orderBy('id')->pluck('action')->all())->toBe([CompanyAction::Fired, CompanyAction::Closed]);

    // Nothing can be changed afterwards.
    $page->assertDontSee(__('dashboard.companies.hire'))
        ->set('employeeName', 'Baker')->call('hire')->assertHasErrors('company');
    $page->call('close')->assertHasErrors('company');
    $this->get('/admin/companies')->assertDontSee('Bakery');
    $this->get('/admin/companies?status=closed')->assertSee('Bakery');
});

it('finds companies by name, number, owner and employee', function (string $search) {
    registeredCompany(worker('Founder'))->employees()->attach(worker('Worker')->uuid, ['role' => 'employee']);
    registeredCompany(name: 'Garage', number: '22222222');

    Livewire::actingAs(companyStaff(DashboardPermission::ViewCompanies))->test('pages::admin.companies.index')
        ->set('search', $search)->assertSee('Bakery')->assertDontSee('Garage');
})->with(['Bak', '1111', 'Founder', 'Worker']);

it('shows players only the companies where they work', function () {
    $manager = worker('Manager', linked: true);
    $worker = worker('Worker', linked: true);
    $company = registeredCompany();
    $company->employees()->attach([$manager->uuid => ['role' => 'manager'], $worker->uuid => ['role' => 'employee']]);
    $other = registeredCompany(name: 'Garage', number: '22222222');
    $account = $company->bankAccounts()->firstOrFail();
    $account->update(['balance' => '1234.50']);
    $account->transactions()->create([
        'type' => 'payment_received', 'amount' => '12.50', 'balance_after' => '1234.50', 'idempotency_key' => 'pin:1',
        'player_uuid' => $worker->uuid, 'description' => 'PIN',
    ]);
    $page = "/companies/{$company->id}";
    $accountPage = "{$page}/accounts/{$account->id}";

    $this->actingAs($manager->accountLink->user)->get('/companies')->assertOk()->assertSee('Bakery')->assertDontSee('Garage');
    $this->get($page)->assertOk()->assertSee(['Worker', '€1,234.50', __('dashboard.companies.no_consoles')]);
    $this->get($accountPage)->assertOk()->assertSee(['€12.50', 'PIN · Worker']);
    $this->get("/companies/{$other->id}")->assertNotFound();
    // An account of another company, also through the own company.
    $foreign = $other->bankAccounts()->firstOrFail()->id;
    $this->get("{$page}/accounts/{$foreign}")->assertNotFound();
    $this->get("/companies/{$other->id}/accounts/{$foreign}")->assertNotFound();

    $this->actingAs($worker->accountLink->user)->get($page)->assertOk()
        ->assertSee('11111111')->assertDontSee(['€1,234.50', __('dashboard.companies.employees_help'), __('dashboard.companies.no_consoles')]);
    $this->get($accountPage)->assertNotFound();

    $open = Livewire::actingAs($manager->accountLink->user)->test('pages::companies.show', ['company' => (string) $company->id])->assertOk();
    $company->employees()->detach($manager->uuid);
    $open->call('$refresh')->assertNotFound();
    $this->actingAs($manager->accountLink->user)->get('/companies')->assertSee(__('dashboard.companies.own_none'));
});

it('hides a closed company from its owner', function () {
    $owner = worker('Owner', linked: true);
    $company = registeredCompany($owner);
    $company->update(['closed_at' => now()]);

    $this->actingAs($owner->accountLink->user)->get('/companies')->assertDontSee('Bakery');
    $this->get("/companies/{$company->id}")->assertNotFound();
});
