<?php

use App\Enums\DashboardPermission;
use App\Enums\DashboardRole;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Route::middleware(['web', 'can:'.DashboardPermission::ViewUsers->value])->get('/permission-test', fn () => 'ok');
});

it('can be seeded again without losing assignments', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(DashboardPermission::ViewUsers);
    $ids = Permission::query()->pluck('uuid', 'name')->all();

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Permission::query()->pluck('uuid', 'name')->all())->toBe($ids)
        ->and($ids)->toHaveCount(count(DashboardPermission::cases()))
        ->and(Role::query()->pluck('name')->all())->toBe([DashboardRole::Superadmin->value])
        ->and($user->fresh()->can(DashboardPermission::ViewUsers->value))->toBeTrue();
});

it('allows only users with the permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/permission-test')->assertForbidden();

    $user->givePermissionTo(DashboardPermission::ManageUsers);
    $this->get('/permission-test')->assertForbidden();

    $user->givePermissionTo(DashboardPermission::ViewUsers);
    $this->get('/permission-test')->assertOk();
});

it('gives a superadmin every permission', function () {
    $user = User::factory()->create(['email' => 'owner@example.com']);

    $this->artisan('users:make-superadmin', ['email' => 'Owner@Example.com'])->assertSuccessful();

    $user = $user->fresh();
    foreach (DashboardPermission::cases() as $permission) {
        expect($user->can($permission->value))->toBeTrue();
    }
    $this->actingAs($user)->get('/permission-test')->assertOk();
});

it('does not make an unknown user superadmin', function () {
    $this->artisan('users:make-superadmin', ['email' => 'stranger@example.com'])->assertFailed();
});

it('explains when the roles are missing', function () {
    User::factory()->create(['email' => 'owner@example.com']);
    Role::query()->delete();

    $this->artisan('users:make-superadmin', ['email' => 'owner@example.com'])
        ->expectsOutputToContain('RolesAndPermissionsSeeder')
        ->assertFailed();
});

it('keeps the development user when it is seeded again', function () {
    $this->seed(UserSeeder::class);
    $user = User::query()->sole();
    $this->seed(UserSeeder::class);

    expect(User::query()->sole()->uuid)->toBe($user->uuid)
        ->and($user->fresh()->hasRole(DashboardRole::Superadmin))->toBeTrue();
});

it('does not create the development user on a shared server', function (string $environment) {
    app()->detectEnvironment(fn (): string => $environment);

    $this->artisan('db:seed', ['--class' => UserSeeder::class, '--force' => true])->assertSuccessful();

    expect(User::query()->exists())->toBeFalse();
})->with(['staging', 'production']);
