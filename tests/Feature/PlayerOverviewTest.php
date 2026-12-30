<?php

use App\Models\Country;
use App\Models\Language;
use App\Models\PersonalBankAccount;
use App\Models\Player;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

function createOverviewPlayer(string $username = 'Builder', array $values = []): Player
{
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username, ...$values]);
    $player->accountLink()->create(['user_uuid' => User::factory()->create()->uuid]);

    return $player;
}

function createOverviewAccount(Player $player, array $values = []): PersonalBankAccount
{
    return $player->personalBankAccounts()->create(['type' => 'checking', 'currency' => 'EUR', 'balance' => '10.00', ...$values]);
}

function addOverviewTransaction(PersonalBankAccount $account, string $type, string $amount, ?string $description = null): void
{
    $account->transactions()->create([
        'type' => $type, 'amount' => $amount, 'balance_after' => '10.00',
        'idempotency_key' => (string) Str::uuid(), 'description' => $description,
    ]);
}

it('shows players their own profile and accounts', function () {
    $player = createOverviewPlayer(values: [
        'level' => 7,
        'playtime' => 2 * 86400 + 3 * 3600 + 240,
        'last_login' => '2026-12-30 14:05:00',
        'country_id' => Country::query()->create(['name' => 'Netherlands', 'iso' => 'NL', 'flag_code' => 'nl'])->id,
        'language_id' => Language::query()->create(['name' => 'Frisian', 'iso' => 'FY', 'locale' => 'fy_NL'])->id,
    ]);
    $player->prefixes()->createMany([['prefix' => 'Old', 'selected' => false], ['prefix' => '<red>Mayor', 'selected' => true]]);
    createOverviewAccount($player, ['name' => 'Holiday', 'type' => 'savings', 'balance' => '1234567.80']);
    createOverviewAccount(createOverviewPlayer('Stranger'), ['name' => 'Secret']);

    $this->actingAs($player->accountLink->user)->get('/dashboard')->assertOk()
        ->assertSee(['Builder', 'Level 7', '51 h 4 min', '30-12-2026 14:05', 'Netherlands', 'Frisian', '<red>Mayor'])
        ->assertSee(['Holiday', 'Savings account', '€1,234,567.80'])
        ->assertDontSee(['Old', 'Secret']);
    $this->get('/accounts')->assertOk()->assertSee('Holiday')->assertDontSee('Secret');
});

it('shows a new player without details or accounts', function () {
    $this->actingAs(createOverviewPlayer()->accountLink->user);

    $this->get('/dashboard')->assertOk()->assertSee(['0 h 0 min', __('dashboard.accounts.none')]);
    $this->get('/accounts')->assertOk()->assertSee(__('dashboard.accounts.none'));
});

it('shows transactions with the newest first and can filter them', function () {
    $player = createOverviewPlayer();
    $account = createOverviewAccount($player);
    addOverviewTransaction($account, 'deposit', '2000.00');
    addOverviewTransaction($account, 'payment', '12.50', 'Bakery');
    $this->actingAs($player->accountLink->user);

    $this->get("/accounts/{$account->id}")->assertOk()
        ->assertSeeInOrder(['Checking account', "#{$account->id}", 'Payment', 'Bakery', '€12.50', 'Cash deposit', '€2,000.00']);
    $this->get("/accounts/{$account->id}?direction=incoming")->assertSee('Cash deposit')->assertDontSee('Bakery');
    $this->get("/accounts/{$account->id}?direction=outgoing")->assertSee('Bakery')->assertDontSee('Cash deposit');
    $this->get("/accounts/{$account->id}?direction=sideways")->assertOk()->assertSee(['Cash deposit', 'Bakery']);
});

it('uses the separators of the language', function () {
    $player = createOverviewPlayer();
    createOverviewAccount($player, ['balance' => '99999999999999999.99']);
    $player->accountLink->user->update(['locale' => 'nl']);

    $this->actingAs($player->accountLink->user)->get('/accounts')->assertSee('€99.999.999.999.999.999,99');
})->skip(fn () => config('database.default') === 'sqlite', 'SQLite stores decimals as floats.');

it('splits a long history into pages and keeps the filter', function () {
    $player = createOverviewPlayer();
    $account = createOverviewAccount($player);
    foreach (range(1, 26) as $number) {
        addOverviewTransaction($account, 'payment', '1.00', "Shop {$number}.");
    }
    $this->actingAs($player->accountLink->user);

    addOverviewTransaction($account, 'deposit', '5.00', 'Piggy bank.');

    $this->get("/accounts/{$account->id}?direction=outgoing&page=2")->assertSee('Shop 1.')->assertDontSee('Shop 26.');
    Livewire::test('pages::accounts.show', ['account' => (string) $account->id])
        ->set('direction', 'outgoing')->assertSee('Shop 26.')->assertDontSee(['Shop 1.', 'Piggy bank.'])
        ->call('nextPage')->assertSee('Shop 1.')->assertDontSee('Shop 26.')
        ->set('direction', 'all')->assertSee('Piggy bank.')->assertDontSee('Shop 1.');
});

it('hides accounts of other players', function () {
    $account = createOverviewAccount(createOverviewPlayer('Stranger'));
    $this->actingAs(createOverviewPlayer()->accountLink->user);

    $this->get("/accounts/{$account->id}")->assertNotFound();
    $this->get('/accounts/999999')->assertNotFound();
    $this->get('/accounts/99999999999999999999999999')->assertNotFound();
});

it('does not let the browser choose another account', function () {
    $player = createOverviewPlayer();
    $stranger = createOverviewAccount(createOverviewPlayer('Stranger'));
    $this->actingAs($player->accountLink->user);

    Livewire::test('pages::accounts.show', ['account' => (string) createOverviewAccount($player)->id])
        ->set('accountId', (string) $stranger->id);
})->throws(CannotUpdateLockedPropertyException::class);

/** Sends the same request as an open page that refreshes itself. */
function refreshOverviewPage(TestCase $test, string $html): TestResponse
{
    preg_match('/wire:snapshot="([^"]+)"/', $html, $matches);
    // A test runs in one process, but a real request always starts without this state.
    Livewire::flushState();

    return $test->withHeader('X-Livewire', '1')->postJson(Livewire::getUpdateUri(), [
        'components' => [['snapshot' => html_entity_decode($matches[1], ENT_QUOTES), 'updates' => [], 'calls' => []]],
    ]);
}

it('refreshes an open page until the player is unlinked', function () {
    $player = createOverviewPlayer();
    $account = createOverviewAccount($player);
    $this->actingAs($player->accountLink->user);
    $html = $this->get("/accounts/{$account->id}")->getContent();

    $account->update(['balance' => '75.25']);
    refreshOverviewPage($this, $html)->assertOk()->assertSee('75.25');

    $user = $player->accountLink->user;
    $player->accountLink->delete();
    $this->actingAs($user->fresh());
    refreshOverviewPage($this, $html)->assertRedirect('/link');
});

it('stops refreshing after the password changed somewhere else', function () {
    $player = createOverviewPlayer();
    $user = $player->accountLink->user;
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    $html = $this->get('/dashboard')->getContent();
    refreshOverviewPage($this, $html)->assertOk();

    $user->update(['password' => 'another-password']);
    auth()->forgetGuards();

    refreshOverviewPage($this, $html)->assertUnauthorized();
});

it('needs a user with a linked player', function (string $path) {
    $this->get($path)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get($path)->assertRedirect('/link');
})->with(['/dashboard', '/accounts', '/accounts/1']);

it('is read-only', function (string $method) {
    $player = createOverviewPlayer();
    $account = createOverviewAccount($player);

    $this->actingAs($player->accountLink->user)->call($method, "/accounts/{$account->id}")->assertMethodNotAllowed();
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);
