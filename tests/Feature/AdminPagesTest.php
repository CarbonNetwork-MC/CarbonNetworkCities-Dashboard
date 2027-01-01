<?php

use App\Enums\CompanyAction;
use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\BankCard;
use App\Models\Company;
use App\Models\GivenItem;
use App\Models\Item;
use App\Models\Player;
use App\Models\User;
use Database\Seeders\ItemCatalogSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function adminPlayer(string $username): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username]);
}

function adminStaff(DashboardPermission ...$permissions): User
{
    $user = User::factory()->create(['name' => 'Staff user']);
    adminPlayer('StaffPlayer')->accountLink()->create(['user_uuid' => $user->uuid]);

    return $user->givePermissionTo($permissions);
}

function adminLog(array $values = []): AuditLog
{
    return AuditLog::query()->forceCreate([
        'source' => 'game', 'action' => 'plot.owner_set', 'subject_type' => 'plot', 'subject' => 'AMS-001', ...$values,
    ]);
}

it('shows only the pages for staff that the user may open', function () {
    $staff = adminStaff();
    $this->actingAs($staff);
    $this->get('/dashboard')->assertDontSee(route('admin.index'));
    $this->get('/admin')->assertForbidden();
    $this->get('/admin/logs')->assertForbidden();

    $staff->givePermissionTo(DashboardPermission::ViewLogs);
    $this->get('/dashboard')->assertSee(route('admin.index'))->assertDontSee(route('admin.logs'));
    $this->get('/admin')->assertRedirect('/admin/logs');
    $this->get('/admin/logs')->assertOk()->assertSee(__('dashboard.back_to_dashboard'))
        ->assertDontSee(route('admin.grants'))->assertDontSee(route('accounts.index'));

    $staff->givePermissionTo(DashboardPermission::ViewGrants);
    $this->get('/admin')->assertRedirect('/admin/grants');
    $this->get('/admin/logs')->assertSee(route('admin.grants'));
});

it('groups the pages for staff and opens the group of the current page', function () {
    $this->actingAs(adminStaff(DashboardPermission::ViewGrants, DashboardPermission::ManageLists));

    // A group with one page has no heading.
    $this->get('/admin/countries')->assertOk()->assertSee(__('dashboard.admin_groups.lists'))
        ->assertSee(route('admin.colors.index'))->assertSee(route('admin.languages'))->assertSee('{ open: true }', false)
        ->assertSee(route('admin.grants'))->assertDontSee(__('dashboard.admin_groups.players'));
    $this->get('/admin/grants')->assertSee('{ open: false }', false)->assertDontSee('{ open: true }', false);
});

it('needs a linked player for the pages for staff', function () {
    $user = User::factory()->create()->givePermissionTo(DashboardPermission::ViewLogs);

    $this->actingAs($user)->get('/admin/logs')->assertRedirect('/link');
});

it('shows who changed what, without email addresses', function () {
    $staff = adminStaff(DashboardPermission::ViewLogs);
    adminLog(['actor_player_uuid' => adminPlayer('Builder')->uuid, 'after' => ['owner_name' => 'New owner', 'open' => false]]);
    adminLog(['source' => 'dashboard', 'actor_user_uuid' => User::factory()->create(['name' => 'Other', 'email' => 'secret@example.com'])->uuid]);
    adminLog(['action' => 'plot.something_new', 'subject' => '<b>x</b>']);

    $this->actingAs($staff)->get('/admin/logs')->assertOk()
        ->assertSee(['Builder', 'Other', 'AMS-001', 'New owner', 'false', '<b>x</b>'])
        ->assertSee(__('dashboard.logs.actions.plot.owner_set'))
        ->assertSee('plot.something_new')
        ->assertSee(__('dashboard.logs.unknown_actor'))
        ->assertDontSee('secret@example.com');
});

it('names the profession of given experience and keeps Cities experience apart', function () {
    adminLog(['action' => 'player.experience_given', 'after' => ['profession' => 'mining', 'experience' => 10]]);
    adminLog(['action' => 'player.experience_taken', 'after' => ['profession' => 'fishing', 'experience' => 10]]);
    adminLog(['action' => 'player.level_experience_given', 'after' => ['experience' => 10]]);

    $this->actingAs(adminStaff(DashboardPermission::ViewLogs))->get('/admin/logs')->assertOk()
        ->assertSee(['Mining EXP given', 'Fishing EXP taken', 'Cities EXP given'])
        ->assertDontSee(':profession');
});

it('filters the audit log', function (array $filters, array $subjects) {
    $builder = adminPlayer('Builder_1');
    adminLog(['subject' => 'ONE', 'actor_player_uuid' => $builder->uuid, 'created_at' => '2026-03-01 23:59:59']);
    adminLog(['subject' => 'TWO', 'subject_type' => 'city', 'player_uuid' => $builder->uuid, 'created_at' => '2026-03-02 00:00:00']);
    $user = User::factory()->create(['name' => 'Builder_1']);
    adminLog(['subject' => 'THREE', 'source' => 'dashboard', 'actor_user_uuid' => $user->uuid, 'created_at' => '2026-03-03 12:00:00']);

    $page = Livewire::actingAs(adminStaff(DashboardPermission::ViewLogs))->withQueryParams($filters)->test('pages::admin.logs');

    foreach (['ONE', 'TWO', 'THREE'] as $subject) {
        in_array($subject, $subjects, true) ? $page->assertSee($subject) : $page->assertDontSee($subject);
    }
    $page->call('clearFilters')->assertSee(['ONE', 'TWO', 'THREE']);
})->with([
    'actor in the game or on the Dashboard' => [['actor' => 'builder_'], ['ONE', 'THREE']],
    'player' => [['player' => 'Builder_1'], ['TWO']],
    'type' => [['type' => 'city'], ['TWO']],
    'source' => [['source' => 'dashboard'], ['THREE']],
    'period' => [['from' => '2026-03-01', 'until' => '2026-03-01'], ['ONE']],
    'invalid values' => [['from' => 'x', 'tab' => 'x'], ['ONE', 'TWO', 'THREE']],
]);

it('shows given items, companies and bank cards', function () {
    $this->seed(ItemCatalogSeeder::class);
    $giver = adminPlayer('Giver');
    $receiver = adminPlayer('Receiver');
    $item = Item::query()->where('internal_id', 'carbonnetwork:schrikhek')->sole();
    GivenItem::query()->forceCreate([
        'item_id' => $item->id, 'player_uuid' => $receiver->uuid, 'given_by_player_uuid' => $giver->uuid, 'quantity' => 7,
    ]);
    $company = Company::query()->create(['coc_number' => '12345678', 'name' => 'Bakery']);
    $company->history()->create([
        'action' => CompanyAction::Hired, 'player_uuid' => $receiver->uuid, 'role' => 'manager', 'actor_player_uuid' => $giver->uuid,
    ]);
    Company::query()->create(['coc_number' => '87654321', 'name' => 'Butcher'])->history()->create(['action' => CompanyAction::Closed]);
    BankCard::query()->create(['company_id' => $company->id, 'player_uuid' => $receiver->uuid]);

    $page = Livewire::actingAs(adminStaff(DashboardPermission::ViewLogs))->test('pages::admin.logs');

    $page->set('tab', 'items')->assertSee(['Giver', 'Receiver', $item->plainName(), '7']);
    $page->set('tab', 'companies')->assertSee(['Bakery', 'Butcher', __('dashboard.logs.company_actions.hired'), __('dashboard.logs.roles.manager')]);
    $page->set('company', 'bak')->assertSee('Bakery')->assertDontSee('Butcher');
    $page->set('tab', 'cards')->assertSee([__('dashboard.logs.cards.company'), 'Bakery', __('dashboard.logs.unknown_actor')]);
    $page->set('player', 'Giver')->assertSee(__('dashboard.logs.none'));
});
