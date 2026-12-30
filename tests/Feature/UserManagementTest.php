<?php

use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Enums\DashboardRole;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Player;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function managedUser(string $name, ?string $playerName = null): User
{
    $user = User::factory()->create(['name' => $name, 'email' => Str::lower($name).'@example.com']);
    if ($playerName !== null) {
        Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $playerName])
            ->accountLink()->create(['user_uuid' => $user->uuid]);
    }

    return $user;
}

function manager(DashboardPermission ...$permissions): User
{
    return managedUser('Manager', 'ManagerPlayer')->givePermissionTo($permissions);
}

function superadmin(string $name = 'Owner'): User
{
    return managedUser($name, $name.'Player')->assignRole(DashboardRole::Superadmin);
}

function managedRole(string $name, DashboardPermission ...$permissions): Role
{
    return Role::query()->create(['name' => $name, 'guard_name' => 'web'])->givePermissionTo($permissions);
}

function userPage(User $actor, User $user): Testable
{
    return Livewire::actingAs($actor)->test('pages::admin.users.show', ['user' => $user->uuid]);
}

function rolePage(User $actor, ?Role $role = null): Testable
{
    return Livewire::actingAs($actor)->test('pages::admin.roles.edit', ['role' => $role?->uuid]);
}

it('needs a permission for every page', function () {
    $user = managedUser('Someone');
    $role = managedRole('Support');
    $manager = manager();
    $this->actingAs($manager);
    foreach (['/admin/users', "/admin/users/{$user->uuid}", '/admin/roles', '/admin/roles/create', "/admin/roles/{$role->uuid}"] as $page) {
        $this->get($page)->assertForbidden();
    }

    $manager->givePermissionTo(DashboardPermission::ViewUsers);
    $this->get('/admin/users')->assertOk()->assertSee('Someone')->assertDontSee(route('admin.roles.index'));
    $this->get("/admin/users/{$user->uuid}")->assertOk()->assertSee('someone@example.com')
        ->assertDontSee(__('dashboard.users.delete'))->assertDontSee(__('dashboard.users.new_role'));
    $this->get('/admin/users/'.Str::uuid())->assertNotFound();
    $this->get('/admin/roles')->assertForbidden();

    $manager->givePermissionTo(DashboardPermission::ManageRoles);
    foreach (['/admin/roles', '/admin/roles/create', "/admin/roles/{$role->uuid}"] as $page) {
        $this->get($page)->assertOk();
    }
});

it('refuses every change without the right permission', function () {
    $user = managedUser('Someone', 'SomePlayer');
    $role = managedRole('Support');
    $viewer = manager(DashboardPermission::ViewUsers);

    foreach (['sendResetLink', 'unlink', 'delete'] as $action) {
        userPage($viewer, $user)->call($action)->assertForbidden();
    }
    userPage($viewer, $user)->set('newRole', $role->uuid)->call('addRole')->assertForbidden();
    rolePage($viewer)->set('name', 'New')->call('save')->assertForbidden();
    rolePage($viewer, $role)->call('delete')->assertForbidden();

    expect($user->fresh()->accountLink)->not->toBeNull()
        ->and($user->fresh()->roles)->toBeEmpty()
        ->and(Role::query()->count())->toBe(2)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('shows where a page is', function () {
    $user = managedUser('Someone');
    $this->actingAs(superadmin());

    $this->get("/admin/users/{$user->uuid}")->assertSeeInOrder([
        '<nav aria-label="'.__('dashboard.breadcrumbs').'"', route('admin.index'), route('admin.users.index'), 'aria-current="page"', 'Someone',
    ], false);
    foreach (['/accounts', '/profile', '/admin/users', '/admin/roles', '/admin/roles/create', '/admin/grants', '/admin/logs'] as $page) {
        $this->get($page)->assertOk()->assertSee(__('dashboard.breadcrumbs'));
    }
    $this->get('/dashboard')->assertDontSee(__('dashboard.breadcrumbs'));
});

it('finds users by name, email address, player and role', function () {
    managedUser('Alice', 'Miner_1')->assignRole(managedRole('Support'));
    managedUser('Bob', 'MinerX1');
    $manager = manager(DashboardPermission::ViewUsers);
    $page = fn (string $query) => $this->actingAs($manager)->get("/admin/users?{$query}")->assertOk();

    $page('')->assertSee(['alice@example.com', 'bob@example.com']);
    $page('search=ali')->assertSee('alice@example.com')->assertDontSee('bob@example.com');
    $page('search=bob@ex')->assertSee('MinerX1')->assertDontSee('Miner_1');
    $page('search=miner_')->assertSee('Miner_1')->assertDontSee('MinerX1');
    $page('role=Support')->assertSee('Miner_1')->assertDontSee('MinerX1');
    $page('role=Support&search=bob')->assertSee(__('dashboard.users.none'));
});

it('gives and takes a role', function () {
    $user = managedUser('Someone');
    $role = managedRole('Support', DashboardPermission::ViewLogs);
    $manager = manager(DashboardPermission::ViewUsers, DashboardPermission::ManageRoles, DashboardPermission::ViewLogs);
    $page = userPage($manager, $user);

    $page->call('addRole')->assertHasErrors('newRole');
    $page->set('newRole', $role->uuid)->call('addRole')->assertHasNoErrors()->assertSet('newRole', '');
    expect($user->fresh()->can('logs.view'))->toBeTrue();
    $page->call('removeRole', $role->uuid);
    $page->call('removeRole', $role->uuid);
    expect($user->fresh()->can('logs.view'))->toBeFalse();

    $logs = AuditLog::query()->orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe(['user.role_added', 'user.role_removed'])
        ->and($logs[0]->only(['subject_type', 'subject', 'actor_user_uuid', 'before', 'after']))->toBe([
            'subject_type' => 'user', 'subject' => 'Someone', 'actor_user_uuid' => $manager->uuid,
            'before' => null, 'after' => ['role' => 'Support'],
        ]);
});

it('does not let staff give a role with more permissions than they have', function () {
    $user = managedUser('Someone');
    $role = managedRole('Support', DashboardPermission::ManageGrants);
    $manager = manager(DashboardPermission::ViewUsers, DashboardPermission::ManageRoles);
    $superadmin = Role::findByName(DashboardRole::Superadmin->value);

    $page = userPage($manager, $user)->assertDontSee('Support');
    $page->set('newRole', $role->uuid)->call('addRole')->assertForbidden();
    userPage($manager, $user)->set('newRole', $superadmin->uuid)->call('addRole')->assertForbidden();

    expect($user->fresh()->roles)->toBeEmpty();
});

it('does not let staff change themselves or someone with more permissions', function (string $who) {
    $manager = manager(DashboardPermission::ViewUsers, DashboardPermission::ManageUsers, DashboardPermission::ManageRoles);
    $role = managedRole('Empty');
    $user = match ($who) {
        'self' => $manager,
        'superadmin' => superadmin(),
        'more permissions' => managedUser('Someone', 'SomePlayer')->givePermissionTo(DashboardPermission::ManageGrants),
    };

    userPage($manager, $user)->assertDontSee(__('dashboard.users.delete'));
    foreach (['sendResetLink', 'unlink', 'delete'] as $action) {
        userPage($manager, $user)->call($action)->assertForbidden();
    }
    userPage($manager, $user)->set('newRole', $role->uuid)->call('addRole')->assertForbidden();

    expect($user->fresh())->not->toBeNull()->and($user->fresh()->accountLink)->not->toBeNull()
        ->and(AuditLog::query()->count())->toBe(0);
})->with(['self', 'superadmin', 'more permissions']);

it('lets only a superadmin decide about superadmins, and always keeps one', function () {
    $owner = superadmin();
    $other = superadmin('Other');
    $role = Role::findByName(DashboardRole::Superadmin->value);

    userPage($owner, $other)->call('removeRole', $role->uuid)->assertOk();
    expect($other->fresh()->hasRole($role))->toBeFalse();
    userPage($owner, $other)->set('newRole', $role->uuid)->call('addRole')->assertOk();
    expect($other->fresh()->hasRole($role))->toBeTrue();

    userPage($owner, $owner)->call('removeRole', $role->uuid)->assertForbidden();
    userPage($owner, $owner)->call('delete')->assertForbidden();
    rolePage($owner, $role)->assertSee(__('dashboard.roles.superadmin_help'))->call('delete')->assertForbidden();
    rolePage($owner, $role)->set('name', 'Boss')->call('save')->assertForbidden();
    expect($owner->fresh()->hasRole(DashboardRole::Superadmin))->toBeTrue();
});

it('uses the current rights of staff, not those of when the page was opened', function () {
    $user = managedUser('Someone');
    $manager = manager(DashboardPermission::ViewUsers, DashboardPermission::ManageUsers);
    $page = userPage($manager, $user);

    User::query()->findOrFail($manager->uuid)->revokePermissionTo(DashboardPermission::ManageUsers);

    $page->call('delete')->assertForbidden();
    expect($user->fresh())->not->toBeNull();
});

it('takes a permission that was given directly', function () {
    $user = managedUser('Someone')->givePermissionTo([DashboardPermission::ViewLogs, DashboardPermission::ViewGrants]);
    $permission = Permission::findByName('logs.view');
    $page = userPage(superadmin(), $user)->assertSee(__('dashboard.users.direct_permissions'));

    $page->call('removePermission', $permission->uuid)->assertOk();

    expect($user->fresh()->getAllPermissions()->pluck('name')->all())->toBe(['grants.view'])
        ->and(AuditLog::query()->sole()->before)->toBe(['permission' => 'logs.view']);
});

it('sends a password reset link', function () {
    Notification::fake();
    $user = managedUser('Someone');
    $page = userPage(manager(DashboardPermission::ViewUsers, DashboardPermission::ManageUsers), $user);

    $page->call('sendResetLink')->assertOk();
    $page->call('sendResetLink')->assertOk();

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
    expect(AuditLog::query()->sole()->action)->toBe('user.reset_link_sent')
        ->and(AuditLog::query()->sole()->toJson())->not->toContain('@example.com');
});

it('unlinks the player of a user', function () {
    $user = managedUser('Someone', 'SomePlayer');
    $player = $user->accountLink->player;

    userPage(manager(DashboardPermission::ViewUsers, DashboardPermission::ManageUsers), $user)->call('unlink')
        ->assertOk()->assertSee(__('dashboard.users.not_linked'));

    expect($user->fresh()->accountLink)->toBeNull()->and($player->fresh())->not->toBeNull()
        ->and(AuditLog::query()->sole()->only(['action', 'player_uuid']))
        ->toBe(['action' => 'user.unlinked', 'player_uuid' => $player->uuid]);
});

it('deletes a user and keeps the player', function () {
    $user = managedUser('Someone', 'SomePlayer');
    $user->createToken('test');
    $player = $user->accountLink->player;

    userPage(manager(DashboardPermission::ViewUsers, DashboardPermission::ManageUsers), $user)->call('delete')
        ->assertRedirect('/admin/users');

    expect($user->fresh())->toBeNull()->and($player->fresh())->not->toBeNull()
        ->and($player->accountLink()->exists())->toBeFalse()
        ->and(AuditLog::query()->sole()->toJson())->toContain('Someone')->not->toContain('@example.com');
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('creates, changes and deletes a role', function () {
    $owner = superadmin();
    rolePage($owner)->set(['name' => ' Support ', 'permissions' => ['logs.view', 'made.up']])->call('save')
        ->assertHasNoErrors()->assertRedirect('/admin/roles');
    $role = Role::findByName('Support');
    expect($role->permissions->pluck('name')->all())->toBe(['logs.view']);
    $user = managedUser('Someone')->assignRole($role);

    rolePage($owner, $role)->assertSet('permissions', ['logs.view'])
        ->set('permissions', ['grants.view'])->call('save')->assertHasNoErrors();
    expect($user->fresh()->can('grants.view'))->toBeTrue()->and($user->fresh()->can('logs.view'))->toBeFalse();
    rolePage($owner, $role)->call('save')->assertHasNoErrors();

    rolePage($owner, $role)->call('delete')->assertRedirect('/admin/roles');
    expect($user->fresh()->can('grants.view'))->toBeFalse();

    $logs = AuditLog::query()->orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe(['role.created', 'role.changed', 'role.deleted'])
        ->and($logs[1]->before)->toBe(['permissions' => ['logs.view']])
        ->and($logs[1]->after)->toBe(['permissions' => ['grants.view']])
        ->and($logs[2]->before['users'])->toBe(1);
});

it('refuses a role name that is empty or in use', function (string $name) {
    managedRole('Support');

    rolePage(superadmin())->set('name', $name)->call('save')->assertHasErrors('name');

    expect(Role::query()->count())->toBe(2);
})->with(['', 'support', 'superadmin']);

it('lets staff change only roles below their own permissions', function () {
    $manager = manager(DashboardPermission::ManageRoles, DashboardPermission::ViewLogs);
    $own = managedRole('Own', DashboardPermission::ViewLogs);
    $manager->assignRole($own);
    $higher = managedRole('Higher', DashboardPermission::ManageGrants);
    $lower = managedRole('Lower');

    foreach ([$own, $higher] as $role) {
        rolePage($manager, $role)->assertSee(__('dashboard.roles.not_changeable'))->set('name', 'Changed')->call('save')->assertForbidden();
        rolePage($manager, $role)->call('delete')->assertForbidden();
    }
    rolePage($manager, $lower)->set('permissions', ['grants.manage'])->call('save')->assertForbidden();
    rolePage($manager)->set(['name' => 'New', 'permissions' => ['grants.manage']])->call('save')->assertForbidden();
    rolePage($manager, $lower)->set('permissions', ['logs.view'])->call('save')->assertHasNoErrors();

    expect(Role::query()->whereIn('name', ['Changed', 'New'])->exists())->toBeFalse()
        ->and($lower->fresh()->permissions->pluck('name')->all())->toBe(['logs.view']);
});

it('keeps permissions of a role that the Dashboard does not know', function () {
    Permission::query()->create(['name' => 'old.permission', 'guard_name' => 'web']);
    $role = managedRole('Support')->givePermissionTo('old.permission');

    rolePage(superadmin(), $role)->set('permissions', ['logs.view'])->call('save')->assertHasNoErrors();

    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['logs.view', 'old.permission']);
});

it('records a new superadmin from the console once', function () {
    managedUser('Someone');

    $this->artisan('users:make-superadmin', ['email' => 'someone@example.com'])->assertSuccessful();
    $this->artisan('users:make-superadmin', ['email' => 'someone@example.com'])->assertSuccessful();

    expect(AuditLog::query()->sole()->only(['action', 'subject', 'actor_user_uuid']))
        ->toBe(['action' => 'user.role_added', 'subject' => 'Someone', 'actor_user_uuid' => null]);
});

it('has a text for every permission and action', function (string $locale) {
    foreach (DashboardPermission::cases() as $permission) {
        expect(trans()->hasForLocale("dashboard.permissions.{$permission->value}", $locale))->toBeTrue($permission->value);
    }
    foreach (AuditAction::cases() as $action) {
        expect(trans()->hasForLocale("dashboard.logs.actions.{$action->value}", $locale))->toBeTrue($action->value)
            ->and(trans()->hasForLocale('dashboard.logs.types.'.Str::before($action->value, '.'), $locale))->toBeTrue();
    }
})->with(['en', 'nl']);
