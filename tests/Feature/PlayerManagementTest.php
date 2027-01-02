<?php

use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\ChatColor;
use App\Models\Country;
use App\Models\Language;
use App\Models\Player;
use App\Models\User;
use App\Services\CitiesEvents;
use Database\Seeders\ChatColorsSeeder;
use Database\Seeders\LanguagesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, ChatColorsSeeder::class, LanguagesSeeder::class]);
});

function staffFor(DashboardPermission ...$permissions): User
{
    $user = User::factory()->create(['name' => 'Staff member']);
    cityPlayer('StaffPlayer')->accountLink()->create(['user_uuid' => $user->uuid]);

    return $user->givePermissionTo($permissions);
}

function cityPlayer(string $username, array $values = []): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username, ...$values]);
}

function countryOf(string $name, string $iso): Country
{
    return Country::query()->create(['name' => $name, 'iso' => $iso, 'flag_code' => Str::lower($iso)]);
}

function playerPage(Player $player, ?User $actor = null): Testable
{
    return Livewire::actingAs($actor ?? staffFor(DashboardPermission::ViewPlayers, DashboardPermission::ManagePlayers))
        ->test('pages::admin.players.show', ['player' => $player->uuid]);
}

/** Cities must hear about the player this many times. */
function expectPlayerChanged(Player $player, int $times): void
{
    test()->mock(CitiesEvents::class)->shouldReceive('send')->times($times)->with('PLAYER_CHANGED', $player->uuid);
}

it('needs a permission to view players and another one to change them', function () {
    $player = cityPlayer('Builder', ['playtime' => 7260]);
    $prefix = $player->prefixes()->create(['prefix' => 'VIP', 'selected' => true]);
    $staff = staffFor();
    $this->actingAs($staff);
    $this->get('/admin/players')->assertForbidden();
    $this->get("/admin/players/{$player->uuid}")->assertForbidden();

    $staff->givePermissionTo(DashboardPermission::ViewPlayers);
    $this->get('/admin/players')->assertOk()->assertSee('Builder');
    $this->get("/admin/players/{$player->uuid}")->assertOk()->assertSee('VIP')->assertSee('2 h 1 min')
        ->assertSee(__('dashboard.players.no_colors'))
        ->assertDontSee(__('dashboard.players.add_prefix'))->assertDontSee(__('dashboard.players.add_all'));
    $this->get('/admin/players/'.Str::uuid())->assertNotFound();

    expectPlayerChanged($player, 0);
    playerPage($player, $staff)->call('saveOrigin')->assertForbidden();
    playerPage($player, $staff)->set('prefix', 'Owner')->call('addPrefix')->assertForbidden();
    playerPage($player, $staff)->call('removePrefix', $prefix->id)->assertForbidden();
    playerPage($player, $staff)->call('setColors', true)->assertForbidden();
    expect($player->prefixes()->pluck('prefix')->all())->toBe(['VIP'])->and(AuditLog::query()->count())->toBe(0);
});

it('finds players by name, old name and country', function () {
    $norway = countryOf('Norway', 'NO');
    cityPlayer('New_Name', ['country_id' => $norway->id])->pastUsernames()->create(['past_username' => 'OldBuilder']);
    cityPlayer('NewXName');
    $page = Livewire::actingAs(staffFor(DashboardPermission::ViewPlayers))->test('pages::admin.players.index');

    $page->set('search', 'new_')->assertSee('New_Name')->assertDontSee('NewXName')->assertDontSee('OldBuilder')
        ->set('search', 'oldb')->assertSee('New_Name')->assertSee('Formerly OldBuilder')->assertDontSee('NewXName')
        ->set('search', 'nobody')->assertSee(__('dashboard.players.none'))
        ->set(['search' => '', 'country' => (string) $norway->id])->assertSee('New_Name')->assertDontSee('NewXName');
});

it('changes the country and language and records only what is new', function () {
    $norway = countryOf('Norway', 'NO');
    [$english, $dutch] = [Language::query()->where('iso', 'en')->sole(), Language::query()->where('iso', 'nl')->sole()];
    $player = cityPlayer('Builder', ['language_id' => $english->id, 'country_id' => $norway->id]);
    expectPlayerChanged($player, 1);

    $page = playerPage($player)->set('language', (string) $dutch->id)->call('saveOrigin')->assertHasNoErrors();
    $page->call('saveOrigin')->assertHasNoErrors();

    $log = AuditLog::query()->sole();
    expect($player->refresh()->language_id)->toBe($dutch->id)
        ->and($log->action)->toBe('player.language_set')->and($log->subject_type)->toBe('player')
        ->and($log->subject)->toBe('Builder')->and($log->player_uuid)->toBe($player->uuid)
        ->and($log->before)->toBe(['language_id' => $english->id])->and($log->after)->toBe(['language_id' => $dutch->id]);
});

it('only accepts a country that exists and a language that Cities has', function () {
    $german = Language::query()->create(['name' => 'German', 'iso' => 'de', 'locale' => 'de_DE']);
    $player = cityPlayer('Builder');
    expectPlayerChanged($player, 0);

    playerPage($player)->assertDontSee('German')->call('saveOrigin')->assertHasErrors(['country', 'language'])
        ->set(['country' => '999', 'language' => (string) $german->id])->call('saveOrigin')
        ->assertHasErrors(['country', 'language']);
});

it('gives and takes prefixes', function () {
    $player = cityPlayer('Builder');
    $other = cityPlayer('Other')->prefixes()->create(['prefix' => 'Mayor']);
    expectPlayerChanged($player, 2);

    $page = playerPage($player)->set('prefix', '  VIP  ')->call('addPrefix')->assertHasNoErrors()->assertSet('prefix', '')
        ->set('prefix', 'VIP')->call('addPrefix')->assertHasErrors('prefix');
    $prefix = $player->prefixes()->sole();
    expect($prefix->prefix)->toBe('VIP')->and($prefix->selected)->toBeFalse();

    $page->call('removePrefix', $other->id)->call('removePrefix', $prefix->id)->call('removePrefix', $prefix->id);

    $row = ['id' => $prefix->id, 'player_uuid' => $player->uuid, 'prefix' => 'VIP', 'selected' => false];
    expect($player->prefixes()->exists())->toBeFalse()->and($other->fresh())->not->toBeNull()
        ->and(AuditLog::query()->orderBy('id')->pluck('action')->all())->toBe(['player.prefix_added', 'player.prefix_removed'])
        ->and(AuditLog::query()->orderBy('id')->first()->after)->toEqual($row)
        ->and(AuditLog::query()->orderByDesc('id')->first()->before)->toEqual($row);
});

it('refuses prefixes that Cities does not accept', function (string $prefix) {
    $player = cityPlayer('Builder');
    expectPlayerChanged($player, 0);

    playerPage($player)->set('prefix', $prefix)->call('addPrefix')->assertHasErrors('prefix');
})->with(['', '   ', '<red>Admin', '§4Admin', 'Ad\\min', "Ad\nmin", str_repeat('a', 33)]);

it('gives and takes one color or all of them per type', function () {
    $player = cityPlayer('Builder');
    $red = ChatColor::query()->where('name', 'red')->sole();
    $player->chatColors()->create(['color_id' => $red->id, 'type' => 'chat', 'selected' => true]);
    $total = ChatColor::query()->count();
    expectPlayerChanged($player, 3);

    $page = playerPage($player)->assertSee('Dark Blue')
        ->call('setColors', true, $red->id)
        ->call('setColors', true);
    expect($player->chatColors()->where('type', 'chat')->count())->toBe($total)
        ->and($player->chatColors()->where('selected', true)->sole()->color_id)->toBe($red->id)
        ->and(AuditLog::query()->where('action', 'player.color_added')->count())->toBe($total - 1);

    $page->set('colorType', 'prefix')->call('setColors', true, $red->id)
        ->set('colorType', 'chat')->call('setColors', false)->call('setColors', false);

    $removed = AuditLog::query()->where('action', 'player.color_removed');
    expect($player->chatColors()->sole()->type)->toBe('prefix')->and($removed->count())->toBe($total)
        ->and($removed->orderBy('id')->first()->before)->toHaveKeys(['id', 'player_uuid', 'color_id', 'type', 'selected', 'color']);
});
