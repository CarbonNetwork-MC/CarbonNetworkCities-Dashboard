<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('needs a login', function () {
    $this->get('/profile')->assertRedirect('/login');
});

it('saves the name and language without a password', function () {
    $user = User::factory()->create(['locale' => 'en']);

    Livewire::actingAs($user)->test('pages::profile')->assertSet('email', $user->email)
        ->set(['name' => ' New name ', 'locale' => 'nl'])->call('save')
        ->assertHasNoErrors()->assertRedirect('/profile');

    expect($user->fresh())->name->toBe('New name')->locale->toBe('nl')->email_verified_at->not->toBeNull();
    $this->get('/profile')->assertSee('Je gegevens');
});

it('needs the current password for a new email address', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);
    $page = Livewire::actingAs($user)->test('pages::profile')->set('email', ' New@Example.com ');

    $page->call('save')->assertHasErrors('email_password');
    $page->set('email_password', 'wrong')->call('save')->assertHasErrors('email_password')->assertSet('email_password', '');
    expect($user->fresh()->email)->toBe('old@example.com');

    $page->set('email_password', 'password')->call('save')->assertHasNoErrors();
    expect($user->fresh())->email->toBe('new@example.com')->email_verified_at->toBeNull();
});

it('rejects invalid details', function (string $field, string $value) {
    User::factory()->create(['email' => 'taken@example.com']);

    Livewire::actingAs(User::factory()->create())->test('pages::profile')
        ->set(['email_password' => 'password', $field => $value])->call('save')->assertHasErrors($field);
})->with([
    'no name' => ['name', ''],
    'email in use' => ['email', 'taken@example.com'],
    'unknown language' => ['locale', 'xx'],
]);

it('changes the password and keeps this session logged in', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/profile')->assertOk();
    $page = Livewire::test('pages::profile');
    $new = ['password' => 'new-long-password', 'password_confirmation' => 'new-long-password'];

    $page->set(['current_password' => 'wrong', ...$new])->call('changePassword')
        ->assertHasErrors('current_password')->assertSet('password', '');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

    $page->set(['current_password' => 'password', ...$new])->call('changePassword')->assertHasNoErrors();
    expect(Hash::check('new-long-password', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->remember_token)->not->toBe($user->remember_token);
    app('auth')->forgetGuards();
    $this->get('/profile')->assertOk();
});

it('limits password guesses per user', function () {
    $user = User::factory()->create();
    $page = Livewire::actingAs($user)->test('pages::profile');
    foreach (range(1, 6) as $attempt) {
        $page->set('current_password', 'wrong')->call('changePassword');
    }

    $page->set(['current_password' => 'password', 'password' => 'new-long-password', 'password_confirmation' => 'new-long-password'])
        ->call('changePassword')->assertHasErrors('current_password');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
