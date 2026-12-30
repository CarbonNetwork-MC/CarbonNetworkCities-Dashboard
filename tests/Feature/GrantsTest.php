<?php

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

/** @return array<string, mixed> */
function grantForm(array $values = []): array
{
    return [
        'username' => 'Builder', 'item_id' => grantItem()->id, 'quantity' => 3, 'request_id' => (string) Str::uuid(), ...$values,
    ];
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
    $this->get('/grants')->assertForbidden();
    $this->get('/dashboard')->assertDontSee(route('grants.index'));

    $staff->givePermissionTo(DashboardPermission::ViewGrants);
    $this->get('/dashboard')->assertSee(route('grants.index'));
    $this->get('/grants')->assertOk()->assertSee('Builder')
        ->assertDontSee(__('dashboard.grants.add'))->assertDontSee(__('dashboard.grants.remove_confirm'));
    $this->post('/grants', grantForm())->assertForbidden();
    $this->delete("/grants/{$grant->id}")->assertForbidden();

    expect(PlayerGrant::query()->count())->toBe(1)->and(AuditLog::query()->count())->toBe(0);
});

it('sets an item ready for a player and records who did it', function () {
    $player = createGrantPlayer('Builder');
    $staff = createGrantStaff(DashboardPermission::ViewGrants, DashboardPermission::ManageGrants);

    $this->actingAs($staff)->post('/grants', grantForm())->assertRedirect('/grants');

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
    $this->actingAs(createGrantStaff(DashboardPermission::ManageGrants));
    $this->mock(CitiesEvents::class)->shouldReceive('send')->twice()->with('GRANT_ADDED', Mockery::type('int'));
    $form = grantForm();

    $this->post('/grants', $form)->assertRedirect('/grants');
    $this->post('/grants', $form)->assertRedirect('/grants');
    expect(PlayerGrant::query()->count())->toBe(1)->and(AuditLog::query()->count())->toBe(1);

    $this->post('/grants', grantForm());
    expect(PlayerGrant::query()->count())->toBe(2);
});

it('gives the item to the last player who joined with the name', function () {
    createGrantPlayer('Builder', '2026-01-01 12:00:00');
    $current = createGrantPlayer('Builder', '2026-06-01 12:00:00');

    $this->actingAs(createGrantStaff(DashboardPermission::ManageGrants))->post('/grants', grantForm());

    expect(PlayerGrant::query()->sole()->player_uuid)->toBe($current->uuid);
});

it('refuses an unknown player and an impossible quantity', function (array $values, string $field) {
    createGrantPlayer('Builder');
    $this->mock(CitiesEvents::class)->shouldNotReceive('send');

    $this->actingAs(createGrantStaff(DashboardPermission::ManageGrants))
        ->post('/grants', grantForm($values))->assertSessionHasErrors($field);

    expect(PlayerGrant::query()->count())->toBe(0)->and(AuditLog::query()->count())->toBe(0);
})->with([
    [['username' => 'Nobody'], 'username'],
    [['quantity' => 0], 'quantity'],
    [['quantity' => 2305], 'quantity'],
    [['item_id' => 999999], 'item_id'],
    [['request_id' => 'x'], 'request_id'],
]);

it('refuses money, cards and disabled items', function (string $id) {
    createGrantPlayer('Builder');
    $item = grantItem($id);
    if ($id === 'schrikhek') {
        $item->update(['enabled' => false]);
    }
    $this->actingAs(createGrantStaff(DashboardPermission::ViewGrants, DashboardPermission::ManageGrants));

    $this->get('/grants')->assertOk()->assertDontSee("<option value=\"{$item->id}\"", false);
    $this->post('/grants', grantForm(['item_id' => $item->id]))->assertSessionHasErrors('item_id');

    expect(PlayerGrant::query()->count())->toBe(0);
})->with(['cash_eur_100', 'credit_card', 'company_card', 'coc_card', 'schrikhek']);

it('removes an unclaimed grant and records who did it', function () {
    $player = createGrantPlayer('Builder');
    $grant = createGrant($player);
    $staff = createGrantStaff(DashboardPermission::ManageGrants);

    $this->actingAs($staff)->delete("/grants/{$grant->id}")->assertRedirect();
    $this->delete("/grants/{$grant->id}")->assertRedirect();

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

    $this->actingAs(createGrantStaff(DashboardPermission::ManageGrants))->delete("/grants/{$grant->id}");

    expect($grant->fresh())->not->toBeNull()->and(AuditLog::query()->count())->toBe(0);
});

it('filters on player and status', function () {
    createGrant(createGrantPlayer('Builder_1'));
    createGrant(createGrantPlayer('BuilderX1'));
    createGrant(createGrantPlayer('Claimer'), claimed: true);
    $this->actingAs(createGrantStaff(DashboardPermission::ViewGrants));

    $this->get('/grants')->assertSee(['Builder_1', 'BuilderX1'])->assertDontSee('Claimer');
    $this->get('/grants?status=claimed')->assertSee('Claimer')->assertDontSee('BuilderX1');
    $this->get('/grants?status=all&player=')->assertSee(['Builder_1', 'Claimer']);
    $this->get('/grants?player=builder_')->assertSee('Builder_1')->assertDontSee('BuilderX1');
});
