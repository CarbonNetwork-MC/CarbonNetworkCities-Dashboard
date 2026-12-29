<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('sends a reset link in the language of the user', function () {
    Notification::fake();
    $user = User::factory()->create(['locale' => 'nl']);

    $this->get('/forgot-password')->assertOk();
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

    Notification::assertSentTo($user, function (ResetPassword $notification, array $channels, User $notifiable, ?string $locale) {
        app()->setLocale($locale);
        $mail = (string) $notification->toMail($notifiable)->render();

        return $locale === 'nl' && str_contains($mail, 'Wachtwoord herstellen') && str_contains($mail, 'Kopieer dan deze link');
    });
});

it('does not reveal whether an account exists', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);
    $known = session('status');
    $this->post('/forgot-password', ['email' => 'stranger@example.com'])->assertSessionHasNoErrors();

    expect(session('status'))->toBe($known);
    Notification::assertCount(1);
});

it('changes the password once', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);
    $data = [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-long-password',
        'password_confirmation' => 'new-long-password',
    ];

    $this->get("/reset-password/{$token}?email={$user->email}")->assertOk()->assertSee($user->email);
    $this->post('/reset-password', $data)->assertRedirect('/login')->assertSessionHas('status');
    expect(Hash::check('new-long-password', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->remember_token)->not->toBe($user->remember_token);

    $this->post('/reset-password', $data)->assertSessionHasErrors(['email' => __('passwords.token')]);
});

it('rejects an expired link and gives the same error for an unknown user', function () {
    $user = User::factory()->create();
    $data = [
        'token' => Password::createToken($user),
        'email' => 'stranger@example.com',
        'password' => 'new-long-password',
        'password_confirmation' => 'new-long-password',
    ];
    $this->post('/reset-password', $data)->assertSessionHasErrors(['email' => __('passwords.token')]);

    $this->travel(61)->minutes();
    $this->post('/reset-password', [...$data, 'email' => $user->email])
        ->assertSessionHasErrors(['email' => __('passwords.token')]);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('ends other sessions when the password changes', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/dashboard')->assertOk();

    $user->update(['password' => 'new-long-password']);
    app('auth')->forgetGuards();

    $this->get('/dashboard')->assertRedirect('/login');
});
