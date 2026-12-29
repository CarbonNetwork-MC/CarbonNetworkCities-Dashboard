<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('needs a login', function () {
    $this->get('/profile')->assertRedirect('/login');
    $this->put('/profile')->assertRedirect('/login');
    $this->put('/profile/password')->assertRedirect('/login');
});

it('saves the name and language without a password', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->put('/profile', ['name' => 'New name', 'email' => $user->email, 'locale' => 'nl'])
        ->assertRedirect('/profile')->assertSessionHasNoErrors();

    expect($user->fresh())->name->toBe('New name')->locale->toBe('nl')->email_verified_at->not->toBeNull();
    $this->get('/profile')->assertSee('Je gegevens');
});

it('needs the current password for a new email address', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);
    $data = ['name' => $user->name, 'email' => 'New@Example.com', 'locale' => 'en'];
    $this->actingAs($user);

    $this->put('/profile', $data)->assertSessionHasErrors('email_password');
    $this->put('/profile', [...$data, 'email_password' => 'wrong'])->assertSessionHasErrors('email_password');
    expect($user->fresh()->email)->toBe('old@example.com');

    $this->put('/profile', [...$data, 'email_password' => 'password'])->assertSessionHasNoErrors();
    expect($user->fresh())->email->toBe('new@example.com')->email_verified_at->toBeNull();
});

it('rejects invalid details', function (array $changes, string $field) {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    $this->actingAs($user)->put('/profile', [
        'name' => $user->name, 'email' => $user->email, 'locale' => 'en', 'email_password' => 'password', ...$changes,
    ])->assertSessionHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'email in use' => [['email' => 'taken@example.com'], 'email'],
    'unknown language' => [['locale' => 'xx'], 'locale'],
]);

it('changes the password and keeps this session logged in', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/profile')->assertOk();
    $data = ['password' => 'new-long-password', 'password_confirmation' => 'new-long-password'];

    $this->put('/profile/password', [...$data, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

    $this->put('/profile/password', [...$data, 'current_password' => 'password'])->assertSessionHasNoErrors();
    expect(Hash::check('new-long-password', $user->fresh()->password))->toBeTrue();
    app('auth')->forgetGuards();
    $this->get('/profile')->assertOk();
});
