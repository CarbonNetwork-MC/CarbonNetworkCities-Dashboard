<?php

use App\Enums\DashboardPermission;
use App\Enums\FridgeApplianceType;
use App\Enums\PlotType;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\Company;
use App\Models\Country;
use App\Models\Fridge;
use App\Models\Item;
use App\Models\PinConsole;
use App\Models\PlacedItem;
use App\Models\Player;
use App\Models\Plot;
use App\Models\User;
use App\Services\CitiesEvents;
use Database\Seeders\ItemCatalogSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function worldPlayer(string $username, array $values = []): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username, ...$values]);
}

function worldStaff(DashboardPermission ...$permissions): User
{
    $user = User::factory()->create();
    worldPlayer('WorldStaff')->accountLink()->create(['user_uuid' => $user->uuid]);

    return $user->givePermissionTo($permissions);
}

function worldPage(string $page, array $parameters = [], ?User $actor = null): Testable
{
    return Livewire::actingAs($actor ?? worldStaff(DashboardPermission::ManageRegions))->test("pages::admin.{$page}", $parameters);
}

function plotPage(Plot $plot, ?User $actor = null): Testable
{
    $actor ??= worldStaff(DashboardPermission::ViewPlots, DashboardPermission::ManagePlots);

    return worldPage('plots.show', ['plot' => $plot->id], $actor);
}

/** Cities must load the regions or plots this many times. */
function expectWorldChanged(string $eventType, int $times): void
{
    test()->mock(CitiesEvents::class)->shouldReceive('send')->times($times)
        ->withArgs(fn (string $type): bool => $type === $eventType);
}

function lastLog(): AuditLog
{
    return AuditLog::query()->orderByDesc('id')->firstOrFail();
}

it('needs a permission for every page and action', function () {
    $plot = createPlot();
    $region = $plot->region;
    $staff = worldStaff(DashboardPermission::ViewPlayers);
    $regionPages = [
        '/admin/cities', '/admin/cities/create', "/admin/cities/{$region->city_id}", '/admin/regions', "/admin/regions/{$region->id}",
    ];
    $plotPages = ['/admin/plots', "/admin/plots/{$plot->id}"];
    $this->actingAs($staff);
    foreach ([...$regionPages, ...$plotPages] as $page) {
        $this->get($page)->assertForbidden();
    }

    expectWorldChanged('', 0);
    // Viewing plots gives no right to change them.
    $staff->givePermissionTo(DashboardPermission::ViewPlots);
    foreach (['save', 'giveToPlayer', 'giveToCompany', 'removeOwner', 'addMember', 'delete'] as $action) {
        plotPage($plot, $staff)->call($action)->assertForbidden();
    }
    plotPage($plot, $staff)->call('removeMember', (string) Str::uuid())->assertForbidden();
    foreach (['save', 'delete'] as $action) {
        worldPage('cities.edit', ['city' => $region->city_id], $staff)->call($action)->assertForbidden();
        worldPage('regions.edit', ['region' => $region->id], $staff)->call($action)->assertForbidden();
    }
    foreach ($plotPages as $page) {
        $this->get($page)->assertOk()->assertSee('AMS-001')->assertDontSee(__('dashboard.world.plots.give_to_player'));
    }

    $staff->givePermissionTo(DashboardPermission::ManageRegions);
    foreach ($regionPages as $page) {
        $this->get($page)->assertOk();
    }
    $this->get('/admin/plots/999999')->assertNotFound();
});

it('adds and changes a city', function () {
    $country = Country::query()->create(['name' => 'Netherlands', 'iso' => 'NL', 'flag_code' => 'nl']);
    $actor = worldStaff(DashboardPermission::ManageRegions);
    expectWorldChanged('REGIONS_CHANGED', 2);

    worldPage('cities.edit', actor: $actor)
        ->set(['name' => 'den-haag', 'displayName' => ' Den Haag ', 'country' => (string) $country->id])
        ->call('save')->assertHasNoErrors()->assertRedirect(route('admin.cities.index'));
    $city = City::query()->sole();
    expect($city->only('name', 'display_name', 'country_id'))
        ->toBe(['name' => 'den-haag', 'display_name' => 'Den Haag', 'country_id' => $country->id])
        ->and(lastLog()->only('action', 'subject', 'before'))->toBe(['action' => 'city.created', 'subject' => 'den-haag', 'before' => null])
        ->and(lastLog()->after['display_name'])->toBe('Den Haag');

    // The name is fixed, also when the browser sends another one.
    worldPage('cities.edit', ['city' => $city->id], $actor)
        ->set(['name' => 'other', 'displayName' => '\'s-Gravenhage'])->call('save')->assertHasNoErrors();
    worldPage('cities.edit', ['city' => $city->id], $actor)->call('save')->assertHasNoErrors();
    expect($city->refresh()->only('name', 'display_name'))->toBe(['name' => 'den-haag', 'display_name' => '\'s-Gravenhage'])
        ->and(AuditLog::query()->count())->toBe(2)
        ->and(lastLog()->only('action', 'before', 'after'))->toBe([
            'action' => 'city.changed', 'before' => ['display_name' => 'Den Haag'], 'after' => ['display_name' => '\'s-Gravenhage'],
        ]);
});

it('refuses a city that does not work', function (string $field, string $value) {
    $country = createPlot()->region->city->country_id;
    expectWorldChanged('REGIONS_CHANGED', 0);

    worldPage('cities.edit')->set(['name' => 'utrecht', 'displayName' => 'Utrecht', 'country' => (string) $country])
        ->set($field, $value)->call('save')->assertHasErrors($field);
    expect(City::query()->count())->toBe(1)->and(AuditLog::query()->exists())->toBeFalse();
})->with([
    ['name', 'amsterdam'], ['name', 'Utrecht'], ['name', 'den haag'], ['name', ''], ['name', "utrecht\n"],
    ['displayName', '<red>Utrecht'], ['displayName', 'a\\b'], ['displayName', ' '], ['displayName', str_repeat('a', 51)],
    ['country', '999999'], ['country', ''],
]);

it('changes the name and city of a region', function () {
    $region = createPlot()->region;
    $city = City::query()->create(['name' => 'utrecht', 'display_name' => 'Utrecht', 'country_id' => $region->city->country_id]);
    $actor = worldStaff(DashboardPermission::ManageRegions);
    expectWorldChanged('REGIONS_CHANGED', 1);

    worldPage('regions.edit', ['region' => $region->id], $actor)->assertSet('bounds.corners.x2', '20')
        ->set(['displayName' => 'Old Town', 'city' => (string) $city->id])->call('save')->assertHasNoErrors();
    worldPage('regions.edit', ['region' => $region->id], $actor)->call('save')->assertHasNoErrors();
    worldPage('regions.edit', ['region' => $region->id], $actor)
        ->set(['displayName' => '<b>', 'city' => '999999'])->call('save')->assertHasErrors(['displayName', 'city']);

    expect($region->refresh()->only('name', 'display_name', 'city_id', 'max_x'))
        ->toBe(['name' => 'centre', 'display_name' => 'Old Town', 'city_id' => $city->id, 'max_x' => 20])
        ->and(AuditLog::query()->sole()->action)->toBe('region.changed');
});

/** Values for the corner fields, from two corners. */
function corners(array $first, array $second): array
{
    return array_map(strval(...), [
        'x1' => $first[0], 'y1' => $first[1], 'z1' => $first[2], 'x2' => $second[0], 'y2' => $second[1], 'z2' => $second[2],
    ]);
}

it('moves the borders of a region around its plots', function () {
    $plot = createPlot();
    $region = $plot->region;
    $region->replicate()->fill(['name' => 'east', 'display_name' => 'East', 'min_x' => 21, 'max_x' => 40])->save();
    expectWorldChanged('REGIONS_CHANGED', 1);
    $page = worldPage('regions.edit', ['region' => $region->id]);

    // A shared block, a plot that falls outside, and another world.
    $page->set('bounds.corners', corners([0, 0, 0], [21, 20, 20]))->call('save')
        ->assertHasErrors('bounds')->assertSee(__('dashboard.world.regions.overlaps', ['region' => 'East']))
        ->set('bounds.corners', corners([1, 0, 0], [20, 20, 20]))->call('save')
        ->assertHasErrors('bounds')->assertSee(__('dashboard.world.regions.plot_outside', ['plot' => 'AMS-001']))
        ->set(['bounds.world' => 'germany', 'bounds.corners' => corners([0, 0, 0], [20, 20, 20])])->call('save')->assertHasErrors('bounds');
    expect(AuditLog::query()->exists())->toBeFalse()->and($region->refresh()->min_x)->toBe(0);

    // The corners can be in any order.
    $page->set(['bounds.world' => 'netherlands', 'bounds.corners' => corners([20, 90, -30], [-10, -64, 50])])
        ->call('save')->assertHasNoErrors();
    expect($region->refresh()->only('min_x', 'min_y', 'min_z', 'max_x', 'max_y', 'max_z'))
        ->toBe(['min_x' => -10, 'min_y' => -64, 'min_z' => -30, 'max_x' => 20, 'max_y' => 90, 'max_z' => 50])
        ->and(lastLog()->before)->toBe(['min_x' => 0, 'min_y' => 0, 'min_z' => 0, 'max_y' => 20, 'max_z' => 20]);
});

it('refuses borders that are not possible', function (string $field, string $value) {
    expectWorldChanged('REGIONS_CHANGED', 0);
    worldPage('regions.edit', ['region' => createPlot()->region->id])->set($field, $value)->call('save')->assertHasErrors($field);
})->with([
    ['bounds.world', ''], ['bounds.world', 'my world'], ['bounds.corners.x1', ''], ['bounds.corners.x1', '1.5'],
    ['bounds.corners.y2', '2032'], ['bounds.corners.z1', '-30000001'],
]);

it('moves a plot to the region around it', function () {
    $plot = createPlot();
    $east = $plot->region->replicate()->fill(['name' => 'east', 'min_x' => 21, 'max_x' => 60]);
    $east->save();
    createPlot('AMS-002')->update(['region_id' => $east->id, 'min_x' => 50, 'max_x' => 60]);
    expectWorldChanged('PLOTS_CHANGED', 1);
    $page = plotPage($plot);

    foreach ([
        'in two regions' => [corners([10, 0, 0], [30, 5, 5]), __('dashboard.world.plots.outside_region')],
        'in no region' => [corners([500, 0, 0], [510, 5, 5]), __('dashboard.world.plots.outside_region')],
        'over another plot' => [corners([40, 0, 0], [50, 5, 5]), __('dashboard.world.plots.overlaps', ['plot' => 'AMS-002'])],
    ] as [$corners, $message]) {
        $page->set('bounds.corners', $corners)->call('save')->assertHasErrors('bounds')->assertSee($message);
    }
    $page->set('bounds.world', 'Netherlands')->call('save')->assertHasErrors('bounds');
    expect($plot->refresh()->max_x)->toBe(20)->and(AuditLog::query()->exists())->toBeFalse();

    $page->set(['bounds.world' => 'netherlands', 'bounds.corners' => corners([49, 5, 5], [21, 0, 0])])->call('save')->assertHasNoErrors()
        ->assertSet('bounds.corners.x1', '21');
    expect($plot->refresh()->only('region_id', 'min_x', 'max_x'))->toBe(['region_id' => $east->id, 'min_x' => 21, 'max_x' => 49])
        ->and(lastLog()->after['region_id'])->toBe($east->id);
});

it('keeps everything that belongs to a plot inside it', function (string $kind) {
    $this->seed(ItemCatalogSeeder::class);
    $plot = createPlot();
    $block = ['world' => 'netherlands', 'x' => 9, 'y' => 9, 'z' => 9];
    $company = Company::query()->create(['coc_number' => '12345678', 'name' => 'Bakery']);
    match ($kind) {
        'fridge' => Fridge::query()->create([
            'uuid' => (string) Str::uuid(), 'appliance_type' => FridgeApplianceType::Refrigerator, 'owner_plot_id' => $plot->id, ...$block,
        ]),
        'item' => PlacedItem::query()->forceCreate([
            'uuid' => (string) Str::uuid(), 'item_id' => Item::query()->firstOrFail()->id, 'item_data' => 'x', 'plot_id' => $plot->id,
            'yaw' => 0, 'width' => 1, 'height' => 1, ...$block, 'y' => 9.5,
        ]),
        'lock' => $plot->locks()->create($block),
        'console' => PinConsole::query()->forceCreate([
            'plot_id' => $plot->id, 'company_id' => $company->id,
            'company_bank_account_id' => $company->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR'])->id, ...$block,
        ]),
    };
    expectWorldChanged('PLOTS_CHANGED', 1);
    $page = plotPage($plot);

    $page->set('bounds.corners', corners([0, 0, 0], [8, 20, 20]))->call('save')->assertHasErrors('bounds')
        ->assertSee(__('dashboard.world.plots.content_outside', ['thing' => __("dashboard.world.plots.things.{$kind}"), 'place' => '9, 9, 9']));
    $page->set('bounds.corners', corners([0, 0, 0], [9, 9, 9]))->call('save')->assertHasNoErrors();
    expect($plot->refresh()->max_x)->toBe(9);
})->with(['fridge', 'item', 'lock', 'console']);

it('sets and removes the teleport point, also outside the plot', function () {
    $plot = createPlot();
    expectWorldChanged('PLOTS_CHANGED', 2);
    $page = plotPage($plot);

    $page->set('teleport', ['x' => '-30.5', 'y' => '64', 'z' => '', 'yaw' => '400', 'pitch' => '91'])->call('save')
        ->assertHasErrors(['teleport.z', 'teleport.yaw', 'teleport.pitch']);
    $page->set('teleport', ['x' => '-30.5', 'y' => '64', 'z' => '12.25', 'yaw' => '90', 'pitch' => ''])->call('save')
        ->assertHasNoErrors()->call('save');
    expect($plot->refresh()->only('teleport_x', 'teleport_y', 'teleport_z', 'teleport_yaw', 'teleport_pitch'))
        ->toBe(['teleport_x' => -30.5, 'teleport_y' => 64.0, 'teleport_z' => 12.25, 'teleport_yaw' => 90.0, 'teleport_pitch' => 0.0]);

    $page->set('teleport', ['x' => '', 'y' => '', 'z' => '', 'yaw' => '', 'pitch' => ''])->call('save')->assertHasNoErrors();
    expect($plot->refresh()->teleport_x)->toBeNull()->and($plot->teleport_pitch)->toBeNull()
        ->and(AuditLog::query()->count())->toBe(2);
});

it('waits for a change of regions or plots on another server', function () {
    config(['database.connections.other' => config('database.connections.'.config('database.default'))]);
    DB::connection('other')->select("SELECT GET_LOCK('cities_regions', 0)");
    expectWorldChanged('PLOTS_CHANGED', 0);

    plotPage(createPlot())->set('name', 'New name')->call('save')->assertHasErrors('bounds')->assertSee(__('dashboard.world.busy'));
    DB::purge('other');
})->skip(fn (): bool => DB::getDriverName() === 'sqlite', 'SQLite has no named locks');

it('only deletes what is empty, from the plot up to the city', function () {
    $this->seed(ItemCatalogSeeder::class);
    $plot = createPlot();
    $region = $plot->region;
    $block = ['world' => 'netherlands', 'x' => 1, 'y' => 1, 'z' => 1];
    $fridge = Fridge::query()->create([
        'uuid' => (string) Str::uuid(), 'appliance_type' => FridgeApplianceType::Refrigerator, 'owner_plot_id' => $plot->id, ...$block,
    ]);
    $placed = PlacedItem::query()->forceCreate([
        'uuid' => (string) Str::uuid(), 'item_id' => Item::query()->firstOrFail()->id, 'item_data' => 'x', 'plot_id' => $plot->id,
        'yaw' => 0, 'width' => 1, 'height' => 1, ...$block,
    ]);
    $actor = worldStaff(DashboardPermission::ManageRegions, DashboardPermission::ViewPlots, DashboardPermission::ManagePlots);
    $city = ['city' => $region->city_id];

    expectWorldChanged('PLOTS_CHANGED', 0);
    worldPage('cities.edit', $city, $actor)->assertSee(__('dashboard.world.cities.in_use'))->call('delete')->assertNoRedirect();
    worldPage('regions.edit', ['region' => $region->id], $actor)->assertSee(__('dashboard.world.regions.in_use'))->call('delete')->assertNoRedirect();
    plotPage($plot, $actor)->assertSee(__('dashboard.world.plots.in_use'))->call('delete')->assertNoRedirect();
    $fridge->delete();
    plotPage($plot, $actor)->call('delete')->assertNoRedirect();
    $placed->delete();
    expect(AuditLog::query()->exists())->toBeFalse();

    expectWorldChanged('PLOTS_CHANGED', 1);
    plotPage($plot, $actor)->call('delete')->assertRedirect(route('admin.plots.index'));
    expect($plot->fresh())->toBeNull()->and(lastLog()->only('action', 'subject'))->toBe(['action' => 'plot.deleted', 'subject' => 'AMS-001'])
        ->and(lastLog()->before['type'])->toBe('house');

    expectWorldChanged('REGIONS_CHANGED', 2);
    worldPage('regions.edit', ['region' => $region->id], $actor)->call('delete')->assertRedirect(route('admin.regions.index'));
    worldPage('cities.edit', $city, $actor)->call('delete')->assertRedirect(route('admin.cities.index'));
    expect(City::query()->exists())->toBeFalse()
        ->and(AuditLog::query()->orderBy('id')->pluck('action')->all())->toBe(['plot.deleted', 'region.deleted', 'city.deleted']);
});

it('changes the name and type of a plot', function () {
    $plot = createPlot();
    expectWorldChanged('PLOTS_CHANGED', 1);

    plotPage($plot)->set(['name' => 'Corner Shop', 'type' => 'store'])->call('save')->assertHasNoErrors()
        ->call('save')->assertHasNoErrors()
        ->set(['name' => '<b>', 'type' => 'castle'])->call('save')->assertHasErrors(['name', 'type']);

    expect($plot->refresh()->type)->toBe(PlotType::Store)->and($plot->name)->toBe('Corner Shop')
        ->and(AuditLog::query()->sole()->only('action', 'before', 'after'))->toBe([
            'action' => 'plot.changed',
            'before' => ['name' => 'Canal House', 'type' => 'house'], 'after' => ['name' => 'Corner Shop', 'type' => 'store'],
        ]);
});

it('gives a plot to a player or company, but never to both', function () {
    $plot = createPlot();
    worldPlayer('Builder', ['last_login' => now()->subYear()]);
    $builder = worldPlayer('Builder', ['last_login' => now()]);
    $member = worldPlayer('Member');
    $plot->members()->attach([$builder->uuid, $member->uuid]);
    $company = Company::query()->create(['coc_number' => '12345678', 'name' => 'Bakery']);
    expectWorldChanged('PLOTS_CHANGED', 3);
    $page = plotPage($plot);

    // The last one to join has the name now. An owner is not a member as well.
    $page->set('ownerName', 'Builder')->call('giveToPlayer')->assertHasNoErrors();
    expect($plot->refresh()->owner_player_uuid)->toBe($builder->uuid)
        ->and($plot->members()->pluck('username')->all())->toBe(['Member'])
        ->and(lastLog()->only('action', 'player_uuid', 'before', 'after'))->toBe([
            'action' => 'plot.owner_set', 'player_uuid' => $builder->uuid,
            'before' => ['owner_player_uuid' => null], 'after' => ['owner_player_uuid' => $builder->uuid],
        ]);
    $page->set('ownerName', 'Builder')->call('giveToPlayer')->assertHasNoErrors();

    $page->set('company', (string) $company->id)->call('giveToCompany')->assertHasNoErrors()->assertSee('Bakery');
    expect($plot->refresh()->only('owner_player_uuid', 'owner_company_id'))
        ->toBe(['owner_player_uuid' => null, 'owner_company_id' => $company->id])
        ->and($plot->members()->count())->toBe(1);

    $page->call('removeOwner')->call('removeOwner');
    expect($plot->refresh()->owner_company_id)->toBeNull()->and(lastLog()->action)->toBe('plot.owner_removed')
        ->and(AuditLog::query()->count())->toBe(3);
});

it('refuses an owner that does not exist or is closed', function () {
    $plot = createPlot();
    $closed = Company::query()->create(['coc_number' => '12345678', 'name' => 'Closed shop', 'closed_at' => now()]);
    expectWorldChanged('PLOTS_CHANGED', 0);

    plotPage($plot)->assertDontSee('Closed shop')
        ->set('ownerName', 'Nobody')->call('giveToPlayer')->assertHasErrors('ownerName')
        ->set('company', (string) $closed->id)->call('giveToCompany')->assertHasErrors('company')
        ->set('company', '')->call('giveToCompany')->assertHasErrors('company');
    expect($plot->refresh()->owner_company_id)->toBeNull()->and(AuditLog::query()->exists())->toBeFalse();
});

it('adds and removes members, also from the locks', function () {
    $plot = createPlot();
    $plot->owner()->associate(worldPlayer('Owner'))->save();
    $member = worldPlayer('Member');
    expectWorldChanged('PLOTS_CHANGED', 2);
    $page = plotPage($plot);

    $page->set('memberName', 'Member')->call('addMember')->assertHasNoErrors()->assertSet('memberName', '');
    foreach (['Member', 'Owner', 'Nobody', ''] as $refused) {
        $page->set('memberName', $refused)->call('addMember')->assertHasErrors('memberName');
    }
    $lock = $plot->locks()->create(['world' => 'netherlands', 'x' => 4, 'y' => 5, 'z' => 6]);
    $lock->members()->attach($member, ['plot_id' => $plot->id]);
    $page->call('$refresh')->assertSee('4, 5, 6')
        ->call('removeMember', $member->uuid)->call('removeMember', $member->uuid);

    expect($plot->members()->exists())->toBeFalse()->and($lock->members()->exists())->toBeFalse()
        ->and(AuditLog::query()->orderBy('id')->pluck('action')->all())->toBe(['plot.member_added', 'plot.member_removed'])
        ->and(lastLog()->player_uuid)->toBe($member->uuid);
});

it('filters the plots', function (array $filters, array $codes) {
    $player = createPlot('ONE');
    $player->owner()->associate(worldPlayer('Builder_1'))->save();
    $company = createPlot('TWO');
    $company->ownerCompany()->associate(Company::query()->create(['coc_number' => '12345678', 'name' => 'Bakery']));
    $company->fill(['type' => PlotType::Store])->save();
    createPlot('THREE')->update(['name' => 'Windmill']);
    $actor = worldStaff(DashboardPermission::ViewPlots);

    $plots = Livewire::actingAs($actor)->withQueryParams($filters)->test('pages::admin.plots.index')->viewData('plots');
    expect($plots->pluck('code')->sort()->values()->all())->toBe($codes);
})->with([
    'nothing' => [[], ['ONE', 'THREE', 'TWO']],
    'code' => [['search' => 'tw'], ['TWO']],
    'name' => [['search' => 'windm'], ['THREE']],
    'owner' => [['search' => 'builder_'], ['ONE']],
    'company' => [['search' => 'bake'], ['TWO']],
    'type' => [['type' => 'store'], ['TWO']],
    'region' => [['region' => '999999'], []],
    'owned by a player' => [['owner' => 'player'], ['ONE']],
    'owned by a company' => [['owner' => 'company'], ['TWO']],
    'without an owner and with a search' => [['owner' => 'none', 'search' => 'e'], ['THREE']],
]);

it('shows the plots of a player', function () {
    $player = worldPlayer('Builder');
    createPlot('ONE')->owner()->associate($player)->save();
    createPlot('TWO')->members()->attach($player);
    createPlot('THREE');
    $staff = worldStaff(DashboardPermission::ViewPlayers);
    $url = "/admin/players/{$player->uuid}";

    $this->actingAs($staff)->get($url)->assertSee(['ONE', __('dashboard.players.plot_owner'), 'TWO', __('dashboard.players.plot_member')])
        ->assertDontSee('THREE')->assertDontSee('/admin/plots/');
    $staff->givePermissionTo(DashboardPermission::ViewPlots);
    $this->get($url)->assertSee('/admin/plots/');
});

it('has a text for every action and type in both languages', function (string $locale) {
    app()->setLocale($locale);
    foreach (['city.created', 'city.changed', 'city.deleted', 'region.changed', 'region.deleted', 'plot.changed', 'plot.deleted'] as $action) {
        expect(trans()->hasForLocale("dashboard.logs.actions.{$action}"))->toBeTrue($action);
    }
    foreach (PlotType::cases() as $type) {
        expect(trans()->hasForLocale("dashboard.world.plots.types.{$type->value}"))->toBeTrue($type->value);
    }
})->with(['en', 'nl']);
