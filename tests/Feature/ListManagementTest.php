<?php

use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\ChatColor;
use App\Models\City;
use App\Models\Country;
use App\Models\Player;
use App\Models\User;
use App\Services\CitiesEvents;
use Database\Seeders\ChatColorsSeeder;
use Database\Seeders\CountriesSeeder;
use Database\Seeders\LanguagesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([
        RolesAndPermissionsSeeder::class, ChatColorsSeeder::class, CountriesSeeder::class, LanguagesSeeder::class,
    ]);
});

function listPlayer(string $username, array $values = []): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username, ...$values]);
}

function listStaff(DashboardPermission ...$permissions): User
{
    $user = User::factory()->create();
    listPlayer('ListStaff')->accountLink()->create(['user_uuid' => $user->uuid]);

    return $user->givePermissionTo($permissions);
}

function colorPage(?ChatColor $color = null, ?User $actor = null): Testable
{
    return Livewire::actingAs($actor ?? listStaff(DashboardPermission::ManageLists))
        ->test('pages::admin.colors.edit', ['color' => $color?->id]);
}

function countryPage(?Country $country = null, ?User $actor = null): Testable
{
    return Livewire::actingAs($actor ?? listStaff(DashboardPermission::ManageLists))
        ->test('pages::admin.countries.edit', ['country' => $country?->id]);
}

function customColor(): ChatColor
{
    return ChatColor::query()->create([
        'name' => 'ocean', 'hex' => '#0088FF', 'is_bold' => false, 'open_tag' => '<#0088FF>', 'close_tag' => '</#0088FF>',
    ]);
}

function customCountry(): Country
{
    return Country::query()->create(['name' => 'Belgium', 'iso' => 'BE', 'flag_code' => '\ue240']);
}

/** Cities must load the lists this many times. */
function expectListsChanged(int $times): void
{
    test()->mock(CitiesEvents::class)->shouldReceive('send')->times($times)
        ->withArgs(fn (string $type): bool => $type === 'LISTS_CHANGED');
}

it('needs a permission for every page and action', function () {
    [$color, $country] = [customColor(), customCountry()];
    $staff = listStaff(DashboardPermission::ManagePlayers);
    $pages = [
        '/admin/colors', '/admin/countries', '/admin/languages', '/admin/colors/create',
        "/admin/colors/{$color->id}", '/admin/countries/create', "/admin/countries/{$country->id}",
    ];
    $this->actingAs($staff);
    foreach ($pages as $page) {
        $this->get($page)->assertForbidden();
    }
    expectListsChanged(0);
    colorPage($color, $staff)->call('save')->assertForbidden();
    colorPage($color, $staff)->call('delete')->assertForbidden();
    countryPage($country, $staff)->call('save')->assertForbidden();
    countryPage($country, $staff)->call('delete')->assertForbidden();

    $staff->givePermissionTo(DashboardPermission::ManageLists);
    foreach ($pages as $page) {
        $this->get($page)->assertOk();
    }
    $this->get('/admin/colors/999999')->assertNotFound();
});

it('shows how many players use each row', function () {
    $color = customColor();
    $player = listPlayer('Builder', ['country_id' => customCountry()->id]);
    foreach (['chat', 'level'] as $type) {
        $player->chatColors()->create(['color_id' => $color->id, 'type' => $type]);
    }
    $this->actingAs(listStaff(DashboardPermission::ManageLists));

    $colors = Livewire::test('pages::admin.colors.index')->assertSee('Ocean')->viewData('colors');
    $countries = Livewire::test('pages::admin.countries.index')->assertSee('Belgium')->viewData('countries');
    Livewire::test('pages::admin.languages')->assertSee('Dutch');
    expect($colors->firstWhere('name', 'ocean')->players_count)->toEqual(1)
        ->and($countries->firstWhere('iso', 'BE')->players_count)->toBe(1);
});

it('adds and changes a color with tags for Minecraft', function () {
    expectListsChanged(2);
    colorPage()->set(['name' => ' Ocean  Blue ', 'hex' => '#0088ff', 'bold' => true])->call('save')->assertHasNoErrors();
    $color = ChatColor::query()->where('name', 'ocean_blue')->sole();
    expect($color->open_tag)->toBe('<#0088FF><bold>')->and($color->close_tag)->toBe('</bold></#0088FF>')
        ->and($color->label())->toBe('Ocean Blue')
        ->and(AuditLog::query()->sole()->after)->toEqual(['name' => 'ocean_blue', 'hex' => '#0088FF', 'is_bold' => true]);

    $actor = User::query()->sole();
    colorPage($color, $actor)->assertSet('hex', '#0088ff')->set('bold', false)->call('save')->assertHasNoErrors();
    colorPage($color, $actor)->call('save')->assertHasNoErrors();
    $log = AuditLog::query()->orderByDesc('id')->first();
    expect($color->refresh()->open_tag)->toBe('<#0088FF>')->and(AuditLog::query()->count())->toBe(2)
        ->and($log->action)->toBe('chat_color.changed')
        ->and($log->before)->toBe(['is_bold' => true])->and($log->after)->toBe(['is_bold' => false]);
});

it('refuses names of colors that do not work', function (string $name) {
    expectListsChanged(0);
    colorPage()->set('name', $name)->call('save')->assertHasErrors('name');
})->with(['', 'All', 'Dark Blue', '<red>', 'a&b', str_repeat('a', 33)]);

it('keeps standard colors, but lets staff change how they look', function () {
    $color = ChatColor::query()->where('name', 'dark_blue')->sole();
    expectListsChanged(1);
    $actor = listStaff(DashboardPermission::ManageLists);
    colorPage($color, $actor)->call('delete')->assertForbidden();
    colorPage($color, $actor)->set('name', 'other')->call('save');
    expect($color->refresh()->only('name', 'open_tag'))->toBe(['name' => 'dark_blue', 'open_tag' => '<dark_blue>']);

    colorPage($color, $actor)->set('hex', '#101080')->call('save');
    $this->seed(ChatColorsSeeder::class);
    expect($color->refresh()->only('name', 'open_tag'))->toBe(['name' => 'dark_blue', 'open_tag' => '<#101080>']);
});

it('deletes a color from the players who have it', function () {
    $color = customColor();
    $player = listPlayer('Builder');
    $player->chatColors()->create(['color_id' => $color->id, 'type' => 'chat', 'selected' => true]);
    expectListsChanged(1);

    colorPage($color)->call('delete')->assertRedirect(route('admin.colors.index'));

    $log = AuditLog::query()->sole();
    expect(ChatColor::query()->find($color->id))->toBeNull()->and($player->chatColors()->exists())->toBeFalse()
        ->and($log->action)->toBe('chat_color.removed')->and($log->subject)->toBe('ocean')->and($log->before['players'])->toBe(1);
});

it('adds and changes a country', function () {
    expectListsChanged(2);
    countryPage()->set(['name' => 'Belgium', 'iso' => 'be', 'flagCode' => '\uE240', 'headId' => '12'])
        ->call('save')->assertHasNoErrors();
    $country = Country::query()->where('iso', 'BE')->sole();
    expect($country->auditValues())->toBe(['name' => 'Belgium', 'iso' => 'BE', 'flag_code' => '\ue240', 'headdb_id' => 12, 'delivery_days' => 1]);

    countryPage($country, User::query()->sole())->set('headId', '')->call('save')->assertHasNoErrors();
    expect($country->refresh()->headdb_id)->toBeNull()
        ->and(AuditLog::query()->orderByDesc('id')->first()->only('action', 'before', 'after'))
        ->toBe(['action' => 'country.changed', 'before' => ['headdb_id' => 12], 'after' => ['headdb_id' => null]]);
});

it('refuses a country that does not work', function (string $field, string $value) {
    expectListsChanged(0);
    countryPage()->set(['name' => 'Belgium', 'iso' => 'BE', 'flagCode' => '\ue240'])->set($field, $value)
        ->call('save')->assertHasErrors($field);
})->with([
    ['name', 'netherlands'], ['name', '<red>Belgium'], ['iso', 'nl'], ['iso', 'BEL'], ['iso', '1a'],
    ['flagCode', 'ue240'], ['flagCode', '\u0041'], ['flagCode', '\ud800'], ['flagCode', '\uf900'],
    ['headId', '0'], ['headId', 'abc'],
]);

it('keeps the code of a standard country', function () {
    $country = Country::query()->where('iso', 'NL')->sole();
    expectListsChanged(1);
    $actor = listStaff(DashboardPermission::ManageLists);

    countryPage($country, $actor)->set(['name' => 'Holland', 'iso' => 'XX'])->call('save')->assertHasNoErrors();
    countryPage($country, $actor)->call('delete')->assertForbidden();
    $this->seed(CountriesSeeder::class);

    expect($country->refresh()->only('name', 'iso'))->toBe(['name' => 'Holland', 'iso' => 'NL'])
        ->and(Country::query()->count())->toBe(count(CountriesSeeder::COUNTRIES));
});

it('only deletes a country that nobody uses', function () {
    $country = customCountry();
    $player = listPlayer('Builder', ['country_id' => $country->id]);
    $actor = listStaff(DashboardPermission::ManageLists);
    expectListsChanged(1);

    countryPage($country, $actor)->assertSee(__('dashboard.lists.countries.in_use'))->call('delete')->assertNoRedirect();
    $player->update(['country_id' => null]);
    $city = City::query()->create(['name' => 'brussels', 'display_name' => 'Brussels', 'country_id' => $country->id]);
    countryPage($country, $actor)->call('delete')->assertNoRedirect();
    expect($country->fresh())->not->toBeNull();

    $city->delete();
    countryPage($country, $actor)->call('delete')->assertRedirect(route('admin.countries.index'));
    expect($country->fresh())->toBeNull()->and(AuditLog::query()->sole()->action)->toBe('country.removed');
});
