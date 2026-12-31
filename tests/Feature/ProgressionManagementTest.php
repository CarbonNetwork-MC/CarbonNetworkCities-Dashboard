<?php

use App\Enums\DashboardPermission;
use App\Enums\DashboardRole;
use App\Enums\Profession;
use App\Models\AuditLog;
use App\Models\GemItem;
use App\Models\Item;
use App\Models\LevelPrefix;
use App\Models\Mine;
use App\Models\MineOre;
use App\Models\Player;
use App\Models\ProgressionSetting;
use App\Models\ProgressionUpgradeSetting;
use App\Models\ResourcePrice;
use App\Models\TraderNpc;
use App\Models\User;
use App\Services\CitiesEvents;
use App\Support\ItemUsage;
use App\Support\Materials;
use Database\Seeders\ItemCatalogSeeder;
use Database\Seeders\MiningSeeder;
use Database\Seeders\ProgressionSettingsSeeder;
use Database\Seeders\ResourcePriceSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([
        RolesAndPermissionsSeeder::class, ItemCatalogSeeder::class, MiningSeeder::class,
        ResourcePriceSeeder::class, ProgressionSettingsSeeder::class,
    ]);
    $this->staff = shopStaff(DashboardPermission::ManageProgression, DashboardPermission::ViewPlayers);
});

function progressionPage(string $page, array $parameters = [], ?User $actor = null): Testable
{
    return Livewire::actingAs($actor ?? test()->staff)->test("pages::admin.{$page}", $parameters);
}

function progressionItem(string $key): Item
{
    return Item::query()->where('internal_id', "carbonnetwork:{$key}")->firstOrFail();
}

function mine(string $name = 'quarry', int $x = 0, string $blocks = '80%stone,20%coal_ore'): Mine
{
    return Mine::query()->create([
        'name' => $name, 'world' => 'mines', 'min_x' => $x, 'min_y' => 0, 'min_z' => 0,
        'max_x' => $x + 9, 'max_y' => 9, 'max_z' => 9, 'blocks' => $blocks,
    ]);
}

/** Cities must load something again this many times. */
function expectProgressionEvent(string $eventType, int $times): void
{
    test()->mock(CitiesEvents::class)->shouldReceive('send')->times($times)
        ->withArgs(fn (string $type): bool => $type === $eventType);
}

function lastChange(): AuditLog
{
    return AuditLog::query()->orderByDesc('id')->firstOrFail();
}

it('lets only staff with the permission and superadmins manage progression', function () {
    $mine = mine();
    $player = shopPlayer('Miner');
    $pages = ['/admin/mines', "/admin/mines/{$mine->id}", '/admin/ores', '/admin/sell-prices', '/admin/progression'];
    $other = shopPlayer('Other')->accountLink->user->givePermissionTo(DashboardPermission::ViewPlayers, DashboardPermission::ManagePlayers);
    expectProgressionEvent('', 0);

    $this->actingAs($other);
    foreach ($pages as $page) {
        $this->get($page)->assertForbidden();
    }
    foreach (['saveBlocks', 'saveBorders', 'delete'] as $action) {
        progressionPage('mines.edit', ['mine' => $mine->id], $other)->call($action)->assertForbidden();
    }
    foreach (['saveRules', 'saveUpgrades', 'savePrefixes', 'saveGems'] as $action) {
        progressionPage('progression', actor: $other)->call($action)->assertForbidden();
    }
    foreach (['ores', 'prices'] as $page) {
        progressionPage($page, actor: $other)->call('save')->assertForbidden();
        progressionPage($page, actor: $other)->call('delete', 1)->assertForbidden();
    }
    $playerPage = fn (): Testable => progressionPage('players.progression', ['player' => $player->uuid], $other);
    $playerPage()->assertDontSee(__('dashboard.progression.manage'))->call('changeExperience', true)->assertForbidden();
    $playerPage()->call('resetUpgrades')->assertForbidden();
    $playerPage()->call('setProfession')->assertForbidden();

    $admin = shopPlayer('Admin')->accountLink->user->assignRole(DashboardRole::Superadmin->value);
    foreach ([$this->staff, $admin] as $user) {
        $this->actingAs($user);
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
        $this->get("/admin/players/{$player->uuid}")->assertOk()->assertSee(__('dashboard.progression.manage'));
    }
});

it('changes the blocks of a mine', function () {
    $mine = mine();
    expectProgressionEvent('MINES_CHANGED', 1);

    progressionPage('mines.edit', ['mine' => $mine->id])
        ->assertSet('rows', [['block' => 'STONE', 'share' => '80'], ['block' => 'COAL_ORE', 'share' => '20']])
        ->call('saveBlocks')->assertHasNoErrors()
        ->set('rows.0.share', '75,50')->call('addRow')->set('rows.2', ['block' => 'IRON_ORE', 'share' => '4.5'])
        ->call('saveBlocks')->assertHasNoErrors();

    expect($mine->refresh()->blocks)->toBe('75.5%stone,20%coal_ore,4.5%iron_ore')
        ->and(AuditLog::query()->count())->toBe(1)
        ->and(lastChange()->only('action', 'subject', 'before', 'after'))->toBe([
            'action' => 'mine.blocks_set', 'subject' => 'quarry',
            'before' => ['blocks' => '80%stone,20%coal_ore'], 'after' => ['blocks' => $mine->blocks],
        ]);
});

it('refuses blocks that do not work in a mine', function (array $rows, string $error) {
    $mine = mine();
    expectProgressionEvent('', 0);

    progressionPage('mines.edit', ['mine' => $mine->id])->set('rows', $rows)->call('saveBlocks')->assertHasErrors($error);
    expect($mine->refresh()->blocks)->toBe('80%stone,20%coal_ore');
})->with([
    'nothing' => [[], 'rows'],
    'no share' => [[['block' => 'STONE', 'share' => '0']], 'rows.0.share'],
    'too much' => [[['block' => 'STONE', 'share' => '100.5']], 'rows.0.share'],
    'text' => [[['block' => 'STONE', 'share' => '1e1']], 'rows.0.share'],
    'twice' => [[['block' => 'STONE', 'share' => '50'], ['block' => 'STONE', 'share' => '50']], 'rows.0.block'],
    'no ore' => [[['block' => 'DIRT', 'share' => '50']], 'blocks'],
]);

it('reads blocks that were written in the game', function () {
    expect(mine(blocks: 'stone,2.5%minecraft:coal_ore')->shares())->toBe(['STONE' => '1', 'COAL_ORE' => '2.5']);
});

it('moves a mine, but never into another one', function () {
    $mine = mine();
    mine('other', 20);
    expectProgressionEvent('MINES_CHANGED', 1);

    $page = progressionPage('mines.edit', ['mine' => $mine->id])
        ->set('bounds.corners.x2', '20')->call('saveBorders')->assertHasErrors('bounds');
    expect($mine->refresh()->max_x)->toBe(9);
    // The corners can be typed in any order.
    $page->set(['bounds.corners.x1' => '19', 'bounds.corners.x2' => '-5'])->call('saveBorders')->assertHasNoErrors();
    expect($mine->refresh()->only('min_x', 'max_x'))->toBe(['min_x' => -5, 'max_x' => 19])
        ->and(lastChange()->action)->toBe('mine.borders_set');
});

it('deletes a mine', function () {
    expectProgressionEvent('MINES_CHANGED', 1);

    progressionPage('mines.edit', ['mine' => mine()->id])->call('delete')->assertRedirect(route('admin.mines.index'));
    expect(Mine::query()->exists())->toBeFalse()->and(lastChange()->only('action', 'subject'))->toBe([
        'action' => 'mine.deleted', 'subject' => 'quarry',
    ]);
});

it('adds, changes and removes an ore', function () {
    $item = progressionItem('coal');
    expectProgressionEvent('MINES_CHANGED', 3);

    $page = progressionPage('ores')
        ->set(['block' => 'raw gold block', 'item' => (string) $item->id, 'experience' => '20', 'level' => '3'])
        ->call('save')->assertHasNoErrors()->assertSet('block', '');
    $ore = MineOre::query()->where('block_material', 'RAW_GOLD_BLOCK')->sole();
    expect($ore->only('item_id', 'experience', 'required_level'))
        ->toBe(['item_id' => $item->id, 'experience' => 20, 'required_level' => 3])
        ->and(lastChange()->only('action', 'subject'))->toBe(['action' => 'mine_ore.added', 'subject' => 'RAW_GOLD_BLOCK']);

    // The block is fixed, also when the browser sends another one.
    $page->call('edit', $ore->id)->set(['block' => 'STONE', 'experience' => '25'])->call('save')->assertHasNoErrors();
    expect($ore->refresh()->only('block_material', 'experience'))
        ->toBe(['block_material' => 'RAW_GOLD_BLOCK', 'experience' => 25])
        ->and(lastChange()->only('action', 'before', 'after'))
        ->toBe(['action' => 'mine_ore.changed', 'before' => ['experience' => 20], 'after' => ['experience' => 25]]);

    $page->call('delete', $ore->id)->assertHasNoErrors();
    expect(MineOre::query()->whereKey($ore->id)->exists())->toBeFalse()->and(lastChange()->action)->toBe('mine_ore.removed');
});

it('keeps an ore that a mine uses', function () {
    mine();
    expectProgressionEvent('', 0);

    progressionPage('ores')->call('delete', MineOre::query()->where('block_material', 'COAL_ORE')->sole()->id)
        ->assertHasErrors('ore')->assertSee('quarry');
    expect(MineOre::query()->where('block_material', 'COAL_ORE')->exists())->toBeTrue();
});

it('refuses an ore that does not work', function (string $field, string $value) {
    expectProgressionEvent('', 0);
    $count = MineOre::query()->count();

    progressionPage('ores')
        ->set(['block' => 'DIRT', 'item' => (string) progressionItem('coal')->id, 'experience' => '20', 'level' => '3'])
        ->set($field, $value)->call('save')->assertHasErrors($field);
    expect(MineOre::query()->count())->toBe($count);
})->with([
    ['block', 'COAL_ORE'], ['block', 'BEDROCK'], ['block', 'COAL'], ['block', 'WATER'], ['block', ''],
    ['item', '999999'], ['item', ''], ['experience', '0'], ['experience', '10001'], ['level', '0'], ['level', '26'],
]);

it('sets and removes sell prices', function () {
    $item = progressionItem('coal');
    $price = ResourcePrice::query()->where('item_id', $item->id)->sole();
    TraderNpc::query()->create(['display_name' => 'Old Miner', 'world' => 'mines', 'x' => -1.5, 'y' => 64, 'z' => 2.5, 'yaw' => 0]);
    expectProgressionEvent('TRADERS_CHANGED', 3);

    $page = progressionPage('prices')->assertSee('Old Miner')->assertSee('mines -2, 64, 2')
        ->call('edit', $price->id)->set('price', '12,5')->call('save')->assertHasNoErrors()->assertSet('item', '');
    expect($price->refresh()->price_cents)->toBe(1250)
        ->and(lastChange()->only('action', 'subject'))
        ->toBe(['action' => 'resource_price.changed', 'subject' => 'carbonnetwork:coal']);

    $page->call('delete', $price->id);
    expect(ResourcePrice::query()->whereKey($price->id)->exists())->toBeFalse()
        ->and(lastChange()->action)->toBe('resource_price.removed');

    $page->set(['item' => (string) $item->id, 'price' => '0.05'])->call('save')->assertHasNoErrors();
    expect(ResourcePrice::query()->where('item_id', $item->id)->sole()->price_cents)->toBe(5)
        ->and(lastChange()->action)->toBe('resource_price.added');
});

it('refuses a price that does not work', function (string $price) {
    expectProgressionEvent('', 0);

    progressionPage('prices')->set(['item' => (string) progressionItem('coal')->id, 'price' => $price])
        ->call('save')->assertHasErrors('price');
})->with(['', '0', '0.00', '-1', '1.234', '100000.01', 'abc']);

it('gives no price to money and food', function () {
    expectProgressionEvent('', 0);
    $refused = Item::query()->get()->reject->isSellable();
    expect($refused)->not->toBeEmpty();

    foreach ($refused as $item) {
        progressionPage('prices')->set(['item' => (string) $item->id, 'price' => '1'])->call('save')->assertHasErrors('item');
    }
});

it('changes the rules for everyone', function () {
    expectProgressionEvent('PROGRESSION_SETTINGS_CHANGED', 1);

    progressionPage('progression')->call('saveRules')->assertHasNoErrors()
        ->set(['values.daily_bonus_multiplier' => '2,25', 'values.mine_reset_minutes' => '15', 'values.depleted_block' => 'black concrete'])
        ->set('professions', ['farming', 'mining'])->call('saveRules')->assertHasNoErrors();

    $settings = ProgressionSetting::query()->sole();
    expect($settings->daily_bonus_multiplier)->toBe(2.25)
        ->and($settings->mine_reset_minutes)->toBe(15)
        ->and($settings->depleted_block)->toBe('BLACK_CONCRETE')
        ->and($settings->available_professions->all())->toBe([Profession::Mining, Profession::Farming])
        ->and(AuditLog::query()->count())->toBe(1)
        ->and(lastChange()->action)->toBe('progression.rules_changed')
        ->and(lastChange()->before['mine_reset_minutes'])->toEqual(30)
        ->and(lastChange()->after['mine_reset_minutes'])->toBe(15);
});

it('refuses rules that Cities cannot use', function (string $field, mixed $value) {
    expectProgressionEvent('', 0);
    $before = ProgressionSetting::query()->sole()->getAttributes();

    progressionPage('progression')->set($field, $value)->call('saveRules')->assertHasErrors($field);
    expect(ProgressionSetting::query()->sole()->getAttributes())->toBe($before);
})->with([
    ['values.maximum_level', '24'], ['values.maximum_level', '1001'], ['values.experience_factor', '0'],
    ['values.daily_bonus_minutes', '1441'], ['values.daily_bonus_multiplier', '0.5'], ['values.daily_bonus_multiplier', '1.234'],
    ['values.points_per_level', '1.5'], ['values.double_points_from_level', '1'], ['values.switch_price_base', '-1'],
    ['values.ore_respawn_seconds', '0'], ['values.mine_reset_minutes', ''], ['values.depleted_block', 'COAL_ORE'],
    ['values.depleted_block', 'COAL'], ['professions', []],
]);

it('changes the upgrades', function () {
    expectProgressionEvent('PROGRESSION_SETTINGS_CHANGED', 1);

    progressionPage('progression')->assertSet('upgrades.quick_hands.costs', '1, 1, 2, 2, 3')
        ->set('upgrades.quick_hands', ['required_level' => '3', 'costs' => '1,2 4', 'effect_per_rank' => '3,5'])
        ->set('upgrades.other', ['required_level' => '1', 'costs' => '1', 'effect_per_rank' => '1'])
        ->call('saveUpgrades')->assertHasNoErrors();

    expect(ProgressionUpgradeSetting::query()->where('upgrade', 'quick_hands')->sole()->only('required_level', 'costs', 'effect_per_rank'))
        ->toBe(['required_level' => 3, 'costs' => [1, 2, 4], 'effect_per_rank' => 3.5])
        ->and(ProgressionUpgradeSetting::query()->count())->toBe(6)
        ->and(AuditLog::query()->count())->toBe(1)
        ->and(lastChange()->only('action', 'subject'))->toBe(['action' => 'progression.upgrade_changed', 'subject' => 'quick_hands']);
});

it('refuses upgrades that do not work', function (string $field, string $value) {
    expectProgressionEvent('', 0);

    progressionPage('progression')->set("upgrades.rich_vein.{$field}", $value)
        ->call('saveUpgrades')->assertHasErrors("upgrades.rich_vein.{$field}");
    expect(ProgressionUpgradeSetting::query()->where('upgrade', 'rich_vein')->sole()->costs)->toBe([8]);
})->with([
    ['required_level', '0'], ['required_level', '26'], ['costs', ''], ['costs', '1, 0'], ['costs', '1, a'], ['costs', '1.5'],
    ['costs', implode(',', array_fill(0, 21, '1'))], ['effect_per_rank', '0'], ['effect_per_rank', '101'],
]);

it('changes the prefixes of levels', function () {
    expectProgressionEvent('PROGRESSION_SETTINGS_CHANGED', 1);
    $kept = LevelPrefix::query()->where('prefix', 'Skilled Miner')->sole();

    $page = progressionPage('progression')->call('savePrefixes')->assertHasNoErrors()
        ->call('removePrefix', 0)->call('addPrefix')
        ->set('prefixes.5', ['level' => '2', 'prefix' => ' Rock Breaker '])->set('prefixes.1.level', '13')
        ->call('savePrefixes')->assertHasNoErrors();

    expect(LevelPrefix::query()->orderBy('level')->pluck('level', 'prefix')->all())->toBe([
        'Rock Breaker' => 2, 'Apprentice Miner' => 8, 'Skilled Miner' => 13, 'Expert Miner' => 19, 'Veteran Miner' => 23,
        'Master Miner' => 25,
    ])->and($kept->refresh()->level)->toBe(13)
        ->and($page->get('prefixes.0.prefix'))->toBe('Rock Breaker')
        ->and(lastChange()->action)->toBe('progression.prefixes_changed')
        ->and(lastChange()->before)->toHaveKey('Novice Miner')
        ->and(lastChange()->after)->not->toHaveKey('Novice Miner');
});

it('refuses prefixes that do not work', function (string $field, string $value) {
    expectProgressionEvent('', 0);

    progressionPage('progression')->set("prefixes.0.{$field}", $value)->call('savePrefixes')->assertHasErrors("prefixes.0.{$field}");
    expect(LevelPrefix::query()->where('prefix', 'Novice Miner')->sole()->level)->toBe(4);
})->with([['level', '0'], ['level', '26'], ['prefix', ''], ['prefix', '<red>Miner'], ['prefix', 'master miner'], ['prefix', str_repeat('a', 33)]]);

it('chooses which gems Gem Finder gives', function () {
    GemItem::query()->delete();
    $gem = GemItem::query()->create(['item_id' => shopItem('Topaz')->id]);
    $coal = progressionItem('coal');
    expectProgressionEvent('PROGRESSION_SETTINGS_CHANGED', 1);
    expect(ItemUsage::neededFor($gem->item))->toBe('gems');

    progressionPage('progression')->call('saveGems')->assertHasNoErrors()
        ->set('gems', [(string) $coal->id])->call('saveGems')->assertHasNoErrors();
    expect(GemItem::query()->pluck('item_id')->all())->toBe([$coal->id])
        ->and(lastChange()->only('action', 'after'))
        ->toBe(['action' => 'progression.gems_changed', 'after' => ['gems' => ['carbonnetwork:coal']]])
        ->and(ItemUsage::neededFor($gem->item))->not->toBe('gems');

    $cash = Item::query()->get()->first(fn (Item $item): bool => ! $item->isGrantable());
    progressionPage('progression')->set('gems', [(string) $cash->id])->call('saveGems')->assertHasErrors('gems');
});

it('says when the settings are missing', function () {
    ProgressionSetting::query()->delete();

    progressionPage('progression')->assertOk()->assertSee(__('dashboard.progression.not_ready'));
    progressionPage('players.progression', ['player' => shopPlayer('Miner')->uuid])->assertOk();
});

it('gives and takes experience', function () {
    $player = shopPlayer('Miner');
    expectProgressionEvent('PLAYER_CHANGED', 2);

    $page = progressionPage('players.progression', ['player' => $player->uuid])->set('amount', '1000')
        ->call('changeExperience', true)->assertHasNoErrors()->assertSet('amount', '');
    expect($player->progressions()->sole()->experience)->toBe('1000.00')
        ->and(lastChange()->only('action', 'subject', 'player_uuid'))
        ->toBe(['action' => 'player.experience_given', 'subject' => 'Miner', 'player_uuid' => $player->uuid])
        ->and(lastChange()->after)->toEqual(['profession' => 'mining', 'experience' => 1000]);

    // More than the player has only takes what is there.
    $page->set('amount', '5000')->call('changeExperience', false)->assertHasNoErrors();
    expect($player->progressions()->sole()->experience)->toBe('0.00')
        ->and(lastChange()->action)->toBe('player.experience_taken')->and(lastChange()->after['experience'])->toEqual(1000);
    $page->set('amount', '1')->call('changeExperience', false)->assertHasNoErrors();
    foreach (['', '0', '1.5', '10000001'] as $amount) {
        $page->set('amount', $amount)->call('changeExperience', true)->assertHasErrors('amount');
    }
    expect(AuditLog::query()->count())->toBe(2);
});

it('resets upgrades that the lower level does not pay for', function () {
    $player = shopPlayer('Miner');
    // Level 3, with 2 points.
    $player->progressions()->create(['profession' => Profession::Mining, 'experience' => 1800]);
    $player->progressionUpgrades()->create(['profession' => Profession::Mining, 'upgrade' => 'quick_hands', 'rank' => 1]);
    $page = progressionPage('players.progression', ['player' => $player->uuid]);

    $page->set('amount', '800')->call('changeExperience', false);
    expect($player->progressionUpgrades()->count())->toBe(1);

    $page->set('amount', '800')->call('changeExperience', false);
    expect($player->progressionUpgrades()->exists())->toBeFalse()
        ->and(lastChange()->only('action', 'before'))
        ->toBe(['action' => 'player.upgrades_reset', 'before' => ['quick_hands' => 1, 'profession' => 'mining']]);
});

it('resets upgrades and changes the profession for free', function () {
    $player = shopPlayer('Miner');
    $player->progressionUpgrades()->create(['profession' => Profession::Mining, 'upgrade' => 'apprentice', 'rank' => 2]);
    expectProgressionEvent('PLAYER_CHANGED', 2);
    $page = progressionPage('players.progression', ['player' => $player->uuid]);

    $page->call('resetUpgrades')->call('resetUpgrades')->assertHasNoErrors();
    expect($player->progressionUpgrades()->exists())->toBeFalse()->and(lastChange()->action)->toBe('player.upgrades_reset');

    $page->set('activeProfession', 'farming')->call('setProfession')->assertHasErrors('activeProfession')
        ->set('activeProfession', 'mining')->call('setProfession')->assertHasNoErrors()->call('setProfession');
    expect(Player::query()->findOrFail($player->uuid)->professionState->active_profession)->toBe(Profession::Mining)
        ->and(lastChange()->only('action', 'before', 'after'))->toBe([
            'action' => 'player.profession_set', 'before' => ['profession' => null], 'after' => ['profession' => 'mining'],
        ]);
});

it('knows which materials are blocks', function () {
    expect(Materials::blocks())->toContain('BEDROCK', 'COAL_ORE')->not->toContain('COAL', 'AIR', 'WATER')
        ->and(array_diff(Materials::blocks(), Materials::all()))->toBe([]);
});
