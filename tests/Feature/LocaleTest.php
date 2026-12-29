<?php

use App\Models\Player;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

it('remembers the language of a guest and uses it for a new account', function () {
    $this->from('/login')->post('/locale', ['locale' => 'nl'])->assertRedirect('/login');
    $this->get('/login')->assertSee('Inloggen');

    $this->post('/register', [
        'name' => 'Tester',
        'email' => 'tester@example.com',
        'password' => 'long-password',
        'password_confirmation' => 'long-password',
    ]);

    expect(User::query()->sole()->locale)->toBe('nl');
});

it('saves the language of a user', function () {
    $user = User::factory()->create(['name' => 'Tester', 'locale' => 'en']);
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Miner']);
    $player->accountLink()->create(['user_uuid' => $user->uuid]);

    $this->actingAs($user)->post('/locale', ['locale' => 'nl']);

    expect($user->fresh()->locale)->toBe('nl');
    $this->get('/dashboard')->assertSee('Welkom, Tester');
    $this->get('/profile')->assertSee('Gekoppeld aan Miner.');
});

it('rejects an unknown language', function () {
    $this->post('/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale');
});

it('has the same texts in every language', function () {
    $keys = fn (string $locale): array => array_keys(Arr::dot(require lang_path("{$locale}/dashboard.php")));

    foreach (config('app.available_locales') as $locale) {
        expect($keys($locale))->toBe($keys('en'));
    }
});
