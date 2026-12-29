<?php

use App\Models\User;

it('sends guests to the login page', function () {
    $this->get('/')->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/login')->assertOk()->assertSee('Log in');
});

it('logs a user in and returns to the requested page', function () {
    $user = User::factory()->create(['email' => 'player@example.com']);
    $this->get('/dashboard');

    $this->post('/login', ['email' => ' Player@Example.com ', 'password' => 'password'])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    $this->get('/dashboard')->assertOk()->assertSee($user->name);
    $this->get('/login')->assertRedirect('/dashboard');
});

it('gives the same error for a wrong password and an unknown user', function (string $email) {
    User::factory()->create(['email' => 'player@example.com']);

    $this->post('/login', ['email' => $email, 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
})->with(['player@example.com', 'stranger@example.com']);

it('blocks an account after five failed attempts', function () {
    User::factory()->create(['email' => 'player@example.com']);
    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'player@example.com', 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => 'player@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->travel(61)->seconds();
    $this->post('/login', ['email' => 'player@example.com', 'password' => 'password']);
    $this->assertAuthenticated();
});

it('blocks an IP address that tries many accounts', function () {
    User::factory()->create(['email' => 'player@example.com']);
    foreach (range(1, 30) as $attempt) {
        $this->post('/login', ['email' => "user{$attempt}@example.com", 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => 'player@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('logs a user out and keeps the language', function () {
    $this->actingAs(User::factory()->create(['locale' => 'nl']))->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
    $this->get('/login')->assertSee('Inloggen');
});
