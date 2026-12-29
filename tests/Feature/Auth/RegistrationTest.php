<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function registrationData(array $changes = []): array
{
    return [
        'name' => 'Tester',
        'email' => 'Tester@Example.com',
        'password' => 'long-password',
        'password_confirmation' => 'long-password',
        ...$changes,
    ];
}

it('registers a user without permissions and logs them in', function () {
    $this->get('/register')->assertOk();
    $this->post('/register', registrationData())->assertRedirect('/dashboard');

    $user = User::query()->sole();
    expect($user->email)->toBe('tester@example.com')
        ->and(Str::isUuid($user->uuid))->toBeTrue()
        ->and(Hash::check('long-password', $user->password))->toBeTrue()
        ->and($user->roles)->toBeEmpty();
    $this->assertAuthenticatedAs($user);
    $this->get('/dashboard')->assertOk()->assertSee('No Minecraft account is linked yet.');
});

it('rejects invalid data', function (array $changes, string $field) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->post('/register', registrationData($changes))->assertSessionHasErrors($field);

    $this->assertGuest();
    expect(User::query()->count())->toBe(1);
})->with([
    'email in use' => [['email' => 'TAKEN@example.com'], 'email'],
    'invalid email' => [['email' => 'tester'], 'email'],
    'no name' => [['name' => ''], 'name'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'other confirmation' => [['password_confirmation' => 'something-else'], 'password'],
]);

it('can be closed', function () {
    config(['auth.registration_enabled' => false]);

    $this->get('/register')->assertNotFound();
    $this->post('/register', registrationData())->assertNotFound();
    $this->get('/login')->assertOk()->assertDontSee(route('register'));
    expect(User::query()->count())->toBe(0);
});

it('limits attempts per IP address', function () {
    foreach (range(1, 6) as $attempt) {
        $this->post('/register', registrationData(['name' => '']));
    }

    $this->post('/register', registrationData())->assertTooManyRequests();
});
