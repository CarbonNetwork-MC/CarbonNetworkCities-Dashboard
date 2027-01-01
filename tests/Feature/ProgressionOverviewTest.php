<?php

use App\Enums\Profession;
use App\Models\Player;
use App\Models\ProgressionSetting;
use App\Models\ResourceSale;
use App\Support\Decimals;
use App\Support\ProfessionProgress;
use App\Support\ProgressionRules;
use Database\Seeders\ItemCatalogSeeder;
use Database\Seeders\MiningSeeder;
use Database\Seeders\ProgressionSettingsSeeder;

beforeEach(function () {
    $this->seed([ItemCatalogSeeder::class, MiningSeeder::class, ProgressionSettingsSeeder::class]);
});

function miner(float $experience, string $username = 'Miner'): Player
{
    $player = shopPlayer($username);
    $player->professionState()->create(['active_profession' => Profession::Mining]);
    $player->progressions()->create(['profession' => Profession::Mining, 'experience' => $experience]);

    return $player;
}

it('calculates levels and points like Cities', function () {
    $rules = ProgressionRules::current();

    // The same values as LevelCurveTest and SkillTreeTest in Cities.
    expect(array_map($rules->experienceFor(...), [1, 2, 3, 25]))->toBe([0, 350, 1750, 1715000])
        ->and(array_map($rules->levelAt(...), [0, 349.99, 350, 1749.99, 1750, 1715000, 99999999]))->toBe([1, 1, 2, 2, 3, 25, 25])
        ->and(array_map($rules->pointsAt(...), [1, 2, 9, 10, 25]))->toBe([0, 1, 8, 10, 40])
        ->and($rules->spentPoints(['quick_hands' => 3, 'rich_vein' => 1, 'removed' => 4]))->toBe(12);
});

it('shows the progress towards the next level', function () {
    $player = miner(12530);
    $player->progressionUpgrades()->create(['profession' => Profession::Mining, 'upgrade' => 'quick_hands', 'rank' => 2]);
    $this->actingAs($player->accountLink->user);

    // Level 5 starts at 10,500 and costs 8,750.
    $this->get('/dashboard')->assertOk()->assertSee('2,030/8,750 EXP')->assertSee('23.2% to level 6');
    $this->get('/progression')->assertOk()->assertSee('12,530')->assertSee('Quick Hands')->assertSee('2/5')
        ->assertSee('Now 6%.')->assertSee(__('dashboard.progression.nothing_sold'));

    $progress = ProfessionProgress::of($player->refresh())[0];
    expect($progress->points)->toBe(2)->and($progress->next['level'])->toBeGreaterThan(5);
});

it('keeps counting at the highest level', function () {
    $player = miner(1715000 + 100.5);

    $this->actingAs($player->accountLink->user)->get('/progression')->assertOk()
        ->assertSee(__('dashboard.progression.maximum_level'))->assertSee('201,700.5/201,600 EXP')
        ->assertDontSee(__('dashboard.progression.next_reward', ['level' => 26]));
});

it('shows what is new at the next level', function () {
    $next = ProfessionProgress::of(miner(0))[0]->next;

    expect($next['level'])->toBe(2)->and($next['rewards'])->toContain('Upgrade Quick Hands', 'Upgrade Fast Learner');
    $prefix = ProfessionProgress::of(miner(1750, 'Second'))[0]->next;
    expect($prefix['level'])->toBe(4)->and($prefix['rewards'])->toContain('Prefix Novice Miner');
});

it('shows only what the player sold', function () {
    $player = miner(0);
    $coal = shopItem('Test Coal');
    foreach ([[$player, 10, 150], [$player, 5, 200], [shopPlayer('Someone'), 99, 100]] as [$seller, $quantity, $price]) {
        ResourceSale::query()->create([
            'item_id' => $coal->id, 'player_uuid' => $seller->uuid, 'quantity' => $quantity, 'price_cents' => $price,
        ]);
    }

    $this->actingAs($player->accountLink->user)->get('/progression')->assertOk()
        ->assertSee('Test Coal')->assertSee('15×')->assertSee('€25.00')->assertDontSee('99×');
});

it('tells a player without a profession what to do', function () {
    $player = shopPlayer('Newcomer');
    $this->actingAs($player->accountLink->user);

    foreach (['/dashboard', '/progression'] as $page) {
        $this->get($page)->assertOk()->assertSee(__('dashboard.progression.no_profession'));
    }
    ProgressionSetting::query()->delete();
    $this->get('/progression')->assertOk();
});

it('writes numbers in the language of the user', function () {
    expect(array_map(Decimals::format(...), [0, 10, 1.5, 1234567.25, 100.0]))->toBe(['0', '10', '1.5', '1,234,567.25', '100']);
    app()->setLocale('nl');
    expect(Decimals::format(1234.5))->toBe('1.234,5');
});
