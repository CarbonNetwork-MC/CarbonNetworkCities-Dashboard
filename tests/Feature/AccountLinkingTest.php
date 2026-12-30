<?php

use App\Models\AccountLink;
use App\Models\AccountLinkCode;
use App\Models\Player;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

const LINK_CODE = 'ABCD-EFGH-JKLM';

function createPlayerWithLinkCode(string $code = LINK_CODE, ?CarbonInterface $expiresAt = null): Player
{
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Miner']);
    AccountLinkCode::query()->create([
        'player_uuid' => $player->uuid,
        'code_hash' => AccountLinkCode::hash($code),
        'expires_at' => $expiresAt ?? now('UTC')->addMinutes(15),
    ]);

    return $player;
}

function submitLinkCode(User $user, string $code = LINK_CODE): Testable
{
    return Livewire::actingAs($user)->test('pages::link')->set('code', $code)->call('link');
}

it('calculates the same hash as Cities', function (string $code) {
    // LinkCodeTest in CarbonNetworkCities checks the same value.
    expect(AccountLinkCode::hash($code))->toBe('3f63d25fcb898ecfd6c2e2322bfdb11f44fe17dd0dc359e70b7246224bb223e9');
})->with(['ABCD-EFGH-JKLM', ' abcdefgh jklm ']);

it('shows an unlinked user only the profile and the linking page', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')->assertRedirect('/link');
    $this->get('/link')->assertOk()->assertSee('/account link');
    $this->get('/profile')->assertOk();
});

it('links a player with a code that works once', function () {
    $player = createPlayerWithLinkCode();
    $user = User::factory()->create();

    submitLinkCode($user, 'abcd-efgh-jklm')->assertRedirect('/dashboard');

    expect($user->accountLink()->sole()->player_uuid)->toBe($player->uuid)
        ->and(AccountLinkCode::query()->count())->toBe(0);
    $this->actingAs($user->fresh())->get('/dashboard')->assertOk()->assertSee('Miner');
    $this->get('/link')->assertRedirect('/dashboard');

    submitLinkCode(User::factory()->create())->assertHasErrors('code')->assertSee(__('dashboard.link.invalid_code'));
    expect(AccountLink::query()->count())->toBe(1);
});

it('rejects a wrong or expired code', function () {
    createPlayerWithLinkCode(expiresAt: now('UTC')->subSecond());
    $user = User::factory()->create();

    foreach ([LINK_CODE, 'WRNG-WRNG-WRNG'] as $code) {
        submitLinkCode($user, $code)->assertHasErrors('code')->assertSee(__('dashboard.link.invalid_code'));
    }

    expect(AccountLink::query()->count())->toBe(0);
});

it('keeps the existing link and the code when the player or user is already linked', function (string $linked) {
    $player = createPlayerWithLinkCode();
    $user = User::factory()->create();
    // The page was already open when the link was made.
    $page = Livewire::actingAs($user)->test('pages::link')->set('code', LINK_CODE);
    $existing = $linked === 'player'
        ? $player->accountLink()->create(['user_uuid' => User::factory()->create()->uuid])
        : createPlayerWithLinkCode('OTHR-OTHR-OTHR')->accountLink()->create(['user_uuid' => $user->uuid]);

    $page->call('link')->assertHasErrors('code')->assertSee(__('dashboard.link.already_linked'));

    expect(AccountLink::query()->sole()->is($existing))->toBeTrue()
        ->and(AccountLinkCode::query()->whereKey($player->uuid)->exists())->toBeTrue();
})->with(['player', 'user']);

it('limits attempts per user', function () {
    createPlayerWithLinkCode();
    $user = User::factory()->create();
    foreach (range(1, 6) as $attempt) {
        submitLinkCode($user, 'WRNG-WRNG-WRNG');
    }

    submitLinkCode($user)->assertHasErrors('code');
    expect(AccountLink::query()->count())->toBe(0);

    submitLinkCode(User::factory()->create())->assertRedirect('/dashboard');
});

it('unlinks only the player of the user', function () {
    $user = User::factory()->create();
    createPlayerWithLinkCode()->accountLink()->create(['user_uuid' => $user->uuid]);
    $other = createPlayerWithLinkCode('OTHR-OTHR-OTHR')->accountLink()->create(['user_uuid' => User::factory()->create()->uuid]);

    Livewire::actingAs($user)->test('pages::profile')->call('unlink')->assertRedirect('/link');

    expect(AccountLink::query()->sole()->is($other))->toBeTrue();
    $this->get('/dashboard')->assertRedirect('/link');
});

it('needs a login', function () {
    $this->get('/link')->assertRedirect('/login');
});
