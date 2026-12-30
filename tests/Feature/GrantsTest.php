<?php

use App\Actions\Grants\AddGrant;
use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\Player;
use App\Models\PlayerGrant;
use App\Models\User;
use App\Services\CitiesEvents;
use Database\Seeders\ItemCatalogSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Masmerise\Toaster\Toaster;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, ItemCatalogSeeder::class]);
});

function createGrantStaff(DashboardPermission ...$permissions): User
{
    $user = User::factory()->create();
    createGrantPlayer('Staff')->accountLink()->create(['user_uuid' => $user->uuid]);

    return $user->givePermissionTo($permissions);
}

function createGrantPlayer(string $username, ?string $lastLogin = null): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username, 'last_login' => $lastLogin]);
}

function grantItem(string $id = 'schrikhek'): Item
{
    return Item::query()->where('internal_id', "carbonnetwork:{$id}")->sole();
}

function grantsPage(User $user, array $values = []): Testable
{
    return Livewire::actingAs($user)->test('pages::admin.grants')
        ->set(['username' => 'Builder', 'item_id' => (string) grantItem()->id, 'quantity' => '3', ...$values]);
}

function createGrant(Player $player, bool $claimed = false): PlayerGrant
{
    return $player->grants()->create([
        'grant_type' => 'item', 'item_id' => grantItem()->id, 'quantity' => 3,
        'idempotency_key' => (string) Str::uuid(), 'claimed_at' => $claimed ? now() : null,
    ]);
}

it('needs a permission to view and another one to change grants', function () {
    $grant = createGrant(createGrantPlayer('Builder'));
    $staff = createGrantStaff();
    $this->actingAs($staff);
    $this->get('/admin/grants')->assertForbidden();

    $staff->givePermissionTo(DashboardPermission::ViewGrants);
    $this->get('/grants')->assertRedirect('/admin/grants');
    $this->get('/admin/grants')->assertOk()->assertSee('Builder')
        ->assertDontSee(__('dashboard.grants.add'))->assertDontSee(__('dashboard.grants.remove_confirm'));
    grantsPage($staff)->call('add')->assertForbidden();
    grantsPage($staff)->call('remove', $grant->id)->assertForbidden();

    expect(PlayerGrant::query()->count())->toBe(1)->and(AuditLog::query()->count())->toBe(0);
});

it('sets an item ready for a player and records who did it', function () {
    Toaster::fake();
    $player = createGrantPlayer('Builder');
    $staff = createGrantStaff(DashboardPermission::ViewGrants, DashboardPermission::ManageGrants);

    grantsPage($staff, ['username' => ' Builder '])->call('add')->assertHasNoErrors()
        ->assertSet('username', '')->assertSee('Builder');

    Toaster::assertDispatched(__('dashboard.grants.added', ['username' => 'Builder']));
    $grant = PlayerGrant::query()->sole();
    expect($grant->player_uuid)->toBe($player->uuid)
        ->and($grant->item_id)->toBe(grantItem()->id)
        ->and($grant->quantity)->toBe(3)
        ->and($grant->claimed_at)->toBeNull();
    $log = AuditLog::query()->sole();
    expect($log->only(['action', 'subject_type', 'subject', 'actor_user_uuid', 'player_uuid', 'before']))->toBe([
        'action' => 'grant.added', 'subject_type' => 'grant', 'subject' => 'carbonnetwork:schrikhek',
        'actor_user_uuid' => $staff->uuid, 'player_uuid' => $player->uuid, 'before' => null,
    ])->and($log->source->value)->toBe('dashboard')
        ->and($log->after)->toMatchArray(['id' => $grant->id, 'grant_type' => 'item', 'quantity' => 3]);
});

it('adds one grant when the form is sent twice', function () {
    createGrantPlayer('Builder');
    $staff = createGrantStaff(DashboardPermission::ManageGrants);
    $this->mock(CitiesEvents::class)->shouldReceive('send')->once()->with('GRANT_ADDED', Mockery::type('int'));
    $requestId = (string) Str::uuid();

    foreach (range(1, 2) as $attempt) {
        app(AddGrant::class)->handle($staff, 'Builder', grantItem()->id, 3, $requestId);
    }

    expect(PlayerGrant::query()->count())->toBe(1)->and(AuditLog::query()->count())->toBe(1);
});

it('can add the same grant again on purpose', function () {
    createGrantPlayer('Builder');
    $form = ['username' => 'Builder', 'item_id' => (string) grantItem()->id];

    grantsPage(createGrantStaff(DashboardPermission::ManageGrants))->call('add')->set($form)->call('add')->assertHasNoErrors();

    expect(PlayerGrant::query()->count())->toBe(2);
});

it('gives the item to the last player who joined with the name', function () {
    createGrantPlayer('Builder', '2026-01-01 12:00:00');
    $current = createGrantPlayer('Builder', '2026-06-01 12:00:00');

    grantsPage(createGrantStaff(DashboardPermission::ManageGrants))->call('add');

    expect(PlayerGrant::query()->sole()->player_uuid)->toBe($current->uuid);
});

it('refuses an unknown player and an impossible quantity', function (string $field, string $value) {
    createGrantPlayer('Builder');
    $this->mock(CitiesEvents::class)->shouldNotReceive('send');

    grantsPage(createGrantStaff(DashboardPermission::ManageGrants), [$field => $value])
        ->call('add')->assertHasErrors($field);

    expect(PlayerGrant::query()->count())->toBe(0)->and(AuditLog::query()->count())->toBe(0);
})->with([['username', 'Nobody'], ['quantity', '0'], ['quantity', '2305'], ['item_id', '999999'], ['item_id', '']]);

it('refuses money, cards and disabled items', function (string $id) {
    createGrantPlayer('Builder');
    $item = grantItem($id);
    if ($id === 'schrikhek') {
        $item->update(['enabled' => false]);
    }

    grantsPage(createGrantStaff(DashboardPermission::ManageGrants), ['item_id' => (string) $item->id])
        ->assertDontSeeHtml("<option value=\"{$item->id}\"")
        ->call('add')->assertHasErrors('item_id');

    expect(PlayerGrant::query()->count())->toBe(0);
})->with(['cash_eur_100', 'credit_card', 'company_card', 'coc_card', 'schrikhek']);

it('removes an unclaimed grant and records who did it', function () {
    Toaster::fake();
    $player = createGrantPlayer('Builder');
    $grant = createGrant($player);
    $staff = createGrantStaff(DashboardPermission::ManageGrants);

    grantsPage($staff)->call('remove', $grant->id)->call('remove', $grant->id);

    Toaster::assertDispatched(__('dashboard.grants.removed'));
    Toaster::assertDispatched(__('dashboard.grants.not_removable'));
    expect(PlayerGrant::query()->count())->toBe(0);
    $log = AuditLog::query()->sole();
    expect($log->action)->toBe('grant.removed')
        ->and($log->actor_user_uuid)->toBe($staff->uuid)
        ->and($log->player_uuid)->toBe($player->uuid)
        ->and($log->before)->toMatchArray(['id' => $grant->id, 'quantity' => 3])
        ->and($log->after)->toBeNull();
});

it('keeps a claimed grant', function () {
    $grant = createGrant(createGrantPlayer('Builder'), claimed: true);

    grantsPage(createGrantStaff(DashboardPermission::ManageGrants))->call('remove', $grant->id);

    expect($grant->fresh())->not->toBeNull()->and(AuditLog::query()->count())->toBe(0);
});

it('filters on player and status', function () {
    createGrant(createGrantPlayer('Builder_1'));
    createGrant(createGrantPlayer('BuilderX1'));
    createGrant(createGrantPlayer('Claimer'), claimed: true);
    $this->actingAs(createGrantStaff(DashboardPermission::ViewGrants));

    $this->get('/admin/grants')->assertSee(['Builder_1', 'BuilderX1'])->assertDontSee('Claimer');
    $this->get('/admin/grants?status=claimed')->assertSee('Claimer')->assertDontSee('BuilderX1');
    $this->get('/admin/grants?status=all')->assertSee(['Builder_1', 'Claimer']);
    $this->get('/admin/grants?status=x&player=builder_')->assertSee('Builder_1')->assertDontSee('BuilderX1');
});
