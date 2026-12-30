<?php

use App\Enums\DashboardPermission;
use App\Enums\ItemKind;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\MineOre;
use App\Models\User;
use App\Services\CitiesEvents;
use App\Support\Materials;
use App\Support\MiniMessage;
use Database\Seeders\ItemCatalogSeeder;
use Database\Seeders\MiningSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, ItemCatalogSeeder::class]);
});

function catalogStaff(): User
{
    return User::query()->firstWhere('name', 'Catalog staff')
        ?? tap(shopStaff(DashboardPermission::ManageItems))->update(['name' => 'Catalog staff']);
}

function itemPage(?Item $item = null, ?User $actor = null): Testable
{
    return Livewire::actingAs($actor ?? catalogStaff())->test('pages::admin.items.edit', ['item' => $item?->id]);
}

function categoryPage(?ItemCategory $category = null, ?User $actor = null): Testable
{
    return Livewire::actingAs($actor ?? catalogStaff())->test('pages::admin.categories.edit', ['category' => $category?->id]);
}

function catalogItem(string $key): Item
{
    return Item::query()->where('internal_id', "carbonnetwork:{$key}")->firstOrFail();
}

function itemCategory(string $key = 'food'): ItemCategory
{
    return ItemCategory::query()->where('internal_key', $key)->firstOrFail();
}

/** Cities must load the catalog this many times. */
function expectItemsChanged(int $times): void
{
    test()->mock(CitiesEvents::class)->shouldReceive('send')->times($times)
        ->withArgs(fn (string $type): bool => $type === 'ITEMS_CHANGED');
}

/** Fills in what every new item needs. */
function newItem(string $key, string $kind = 'regular'): Testable
{
    return itemPage()->set([
        'key' => $key, 'kind' => $kind, 'category' => (string) itemCategory()->id, 'name' => '<gold>Apple <bold>Pie', 'material' => 'pumpkin pie',
    ]);
}

it('needs a permission for every page and action', function () {
    $staff = shopStaff(DashboardPermission::ManageProducts);
    [$item, $category] = [catalogItem('test_food'), itemCategory()];
    $pages = [
        '/admin/items', '/admin/items/create', "/admin/items/{$item->id}",
        '/admin/item-categories', '/admin/item-categories/create', "/admin/item-categories/{$category->id}",
    ];
    $this->actingAs($staff);
    foreach ($pages as $page) {
        $this->get($page)->assertForbidden();
    }
    expectItemsChanged(0);
    itemPage($item, $staff)->call('save')->assertForbidden();
    itemPage($item, $staff)->call('setEnabled', false)->assertForbidden();
    categoryPage($category, $staff)->call('save')->assertForbidden();
    categoryPage($category, $staff)->call('delete')->assertForbidden();

    $staff->givePermissionTo(DashboardPermission::ManageItems);
    foreach ($pages as $page) {
        $this->get($page)->assertOk();
    }
    $this->get('/admin/items/999999')->assertNotFound();
    $this->get('/admin/item-categories/999999')->assertNotFound();
});

it('creates a regular item that players can place', function () {
    expectItemsChanged(1);
    newItem('apple_pie')->set([
        'lore' => "<gray>Fresh\n\nToday\n", 'model' => 'carbonnetwork:apple_pie', 'area' => 'street', 'width' => '2', 'height' => '1,5',
    ])->call('save')->assertHasNoErrors()->assertRedirect(route('admin.items.edit', catalogItem('apple_pie')->id));

    $item = catalogItem('apple_pie');
    expect($item->only(['display_name', 'material', 'enabled', 'definition_version', 'created_by_user_uuid']))->toBe([
        'display_name' => '<gold>Apple <bold>Pie', 'material' => 'PUMPKIN_PIE', 'enabled' => true, 'definition_version' => 1,
        'created_by_user_uuid' => catalogStaff()->uuid,
    ])->and($item->data)->toBe([
        'lore' => ['<gray>Fresh', '', 'Today'], 'item_model' => 'carbonnetwork:apple_pie',
        'placement' => ['area' => 'street', 'width' => 2, 'height' => 1.5],
    ])->and($item->isGrantable())->toBeTrue();

    $log = AuditLog::query()->sole();
    expect($log->only(['action', 'subject_type', 'subject', 'before']))->toBe([
        'action' => 'item.created', 'subject_type' => 'item', 'subject' => 'carbonnetwork:apple_pie', 'before' => null,
    ])->and($log->after)->toMatchArray(['name' => '<gold>Apple <bold>Pie', 'placement.area' => 'street']);
});

it('stores an item without properties as a JSON object', function () {
    newItem('plain')->call('save')->assertHasNoErrors();
    expect(catalogItem('plain')->getRawOriginal('data'))->toBe('{}');

    itemPage(catalogItem('plain'))->set('lore', 'Text')->call('save')->assertHasNoErrors();
    itemPage(catalogItem('plain'))->set('lore', '')->call('save')->assertHasNoErrors();
    expect(catalogItem('plain')->getRawOriginal('data'))->toBe('{}');
});

it('creates food and tools as Cities reads them', function () {
    $spoiled = catalogItem('spoiled_food');
    newItem('soup', 'food')->set([
        'shelfLife' => '36', 'unit' => 'hours', 'normal' => '100', 'fridge' => '12,5', 'freezer' => '2', 'spoiled' => (string) $spoiled->id,
    ])->call('save')->assertHasNoErrors();
    newItem('drill', 'tool')->set(['level' => '7', 'speed' => '5.5', 'reward' => true])->call('save')->assertHasNoErrors();

    expect(catalogItem('soup')->data)->toEqual(['food' => [
        'shelf_life_seconds' => 129600, 'normal_decay_rate' => 1, 'refrigerated_decay_rate' => 0.125, 'frozen_decay_rate' => 0.02,
        'spoiled_item_definition_id' => $spoiled->id,
    ]])->and(catalogItem('drill')->data)->toEqual(['tool' => [
        'profession' => 'mining', 'required_level' => 7, 'speed' => 5.5, 'level_reward' => true,
    ]]);
    itemPage(catalogItem('soup'))->assertSet('shelfLife', '36')->assertSet('unit', 'hours')->assertSet('fridge', '12.5');
});

it('refuses what Cities cannot load', function (string $kind, array $values, string $field) {
    expectItemsChanged(0);
    newItem('broken', $kind)->set($values)->call('save')->assertHasErrors($field);
    expect(Item::query()->where('internal_id', 'carbonnetwork:broken')->exists())->toBeFalse();
})->with([
    'an ID with capitals' => ['regular', ['key' => 'Broken'], 'key'],
    'an ID in use' => ['regular', ['key' => 'schrikhek'], 'key'],
    'an unknown material' => ['regular', ['material' => 'BREADD'], 'material'],
    'a block that is no item' => ['regular', ['material' => 'WATER'], 'material'],
    'air' => ['regular', ['material' => 'AIR'], 'material'],
    'an unknown tag' => ['regular', ['name' => '<golden>Bread'], 'name'],
    'only a color' => ['regular', ['name' => '<gold>'], 'name'],
    'an old color code' => ['regular', ['lore' => '§6Bread'], 'lore'],
    'too many lines' => ['regular', ['lore' => str_repeat("line\n", 11)], 'lore'],
    'a model without a namespace' => ['regular', ['model' => 'bread'], 'model'],
    'an unknown category' => ['regular', ['category' => '999999'], 'category'],
    'a width of six' => ['regular', ['area' => 'plot', 'width' => '6'], 'width'],
    'no height' => ['regular', ['area' => 'plot', 'height' => '0'], 'height'],
    'a new card' => ['card', [], 'kind'],
    'food without shelf life' => ['food', ['shelfLife' => '0'], 'shelfLife'],
    'a fridge that does not help' => ['food', ['fridge' => '100'], 'fridge'],
    'a freezer that is warmer' => ['food', ['freezer' => '30'], 'freezer'],
    'a freezer that stops time' => ['food', ['freezer' => '0'], 'freezer'],
    'an unknown spoiled item' => ['food', ['spoiled' => '999999'], 'spoiled'],
    'a tool without speed' => ['tool', ['speed' => '0'], 'speed'],
    'a tool for another profession' => ['tool', ['profession' => 'fishing'], 'profession'],
]);

it('only lets food turn into a regular item that is on', function () {
    $off = shopItem('Off');
    $off->update(['enabled' => false]);
    foreach ([catalogItem('starter_food'), catalogItem('coc_card'), catalogItem('cash_eur_100'), $off] as $item) {
        newItem('soup', 'food')->set('spoiled', (string) $item->id)->call('save')->assertHasErrors('spoiled');
    }
});

it('changes an item, but never its ID, kind or unknown properties', function () {
    $item = shopItem('Bread', ['lore' => ['Old'], 'later' => ['kept' => true]]);
    expectItemsChanged(1);
    itemPage($item)->set([
        'key' => 'other', 'kind' => 'food', 'name' => '<red>Bread', 'lore' => 'New', 'category' => (string) itemCategory('utility')->id,
    ])->call('save')->assertHasNoErrors();
    itemPage($item)->call('save')->assertHasNoErrors();

    $item->refresh();
    expect($item->internal_id)->toBe('carbonnetwork:bread')
        ->and($item->kind())->toBe(ItemKind::Regular)
        ->and($item->data)->toBe(['lore' => ['New'], 'later' => ['kept' => true]]);
    $log = AuditLog::query()->sole();
    expect($log->action)->toBe('item.changed')
        ->and($log->before)->toBe(['name' => '<yellow>Bread', 'category' => 'Food', 'lore' => 'Old'])
        ->and($log->after)->toBe(['name' => '<red>Bread', 'category' => 'Utility', 'lore' => 'New']);
});

it('opens and saves every standard item without a change', function () {
    $this->seed(MiningSeeder::class);
    expectItemsChanged(0);
    $before = Item::query()->orderBy('id')->get()->map->getRawOriginal()->all();
    foreach (Item::all() as $item) {
        itemPage($item)->call('save')->assertHasNoErrors();
    }

    expect(Item::query()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($before);
});

it('changes the look of cards and cash, but not what they are', function () {
    itemPage(catalogItem('cash_eur_500'))->set(['name' => '<green>Five', 'material' => 'PAPER', 'area' => 'street'])
        ->call('save')->assertHasNoErrors();
    itemPage(catalogItem('company_card'))->set(['model' => 'carbonnetwork:new_card', 'lore' => 'Hidden', 'area' => 'street'])
        ->call('save')->assertHasNoErrors();

    expect(catalogItem('cash_eur_500')->data)->toBe(['cash' => ['currency' => 'EUR', 'cents' => 500]])
        ->and(catalogItem('cash_eur_500')->material)->toBe('PAPER')
        ->and(catalogItem('company_card')->data)->toBe(['account_reference' => 'company_id', 'item_model' => 'carbonnetwork:new_card']);
});

it('turns an item off and on again', function () {
    $item = shopItem();
    expectItemsChanged(2);
    itemPage($item)->call('setEnabled', false)->assertHasNoErrors();
    itemPage($item)->call('setEnabled', false)->assertHasNoErrors();
    expect($item->refresh()->enabled)->toBeFalse()->and($item->isGrantable())->toBeFalse();
    itemPage($item)->call('setEnabled', true)->assertHasNoErrors();

    expect($item->refresh()->enabled)->toBeTrue()
        ->and(AuditLog::query()->orderBy('id')->pluck('action')->all())->toBe(['item.turned_off', 'item.turned_on']);
});

it('keeps items on that Cities needs', function () {
    $ore = shopItem('Tin');
    MineOre::query()->create(['block_material' => 'STONE', 'item_id' => $ore->id, 'experience' => 1, 'required_level' => 1]);
    expectItemsChanged(0);
    foreach (['credit_card', 'coc_card', 'cash_eur_1', 'starter_food', 'spoiled_food', 'tin'] as $key) {
        itemPage(catalogItem($key))->call('setEnabled', false)->assertHasErrors('enabled');
        expect(catalogItem($key)->enabled)->toBeTrue();
    }
});

it('does not turn food on without its spoiled item', function () {
    $spoiled = shopItem('Mold');
    $food = shopItem('Cheese', ['food' => [
        'shelf_life_seconds' => 60, 'normal_decay_rate' => 1, 'refrigerated_decay_rate' => 0.5, 'frozen_decay_rate' => 0.1,
        'spoiled_item_definition_id' => $spoiled->id,
    ]]);
    itemPage($spoiled)->call('setEnabled', false)->assertHasErrors('enabled');
    itemPage($food)->call('setEnabled', false)->assertHasNoErrors();
    itemPage($spoiled)->call('setEnabled', false)->assertHasNoErrors();
    itemPage($food)->call('setEnabled', true)->assertHasErrors('enabled');
});

it('shows where an item is used', function () {
    $company = shop();
    $product = shopProduct($company);
    itemPage($product->item)->assertSee(trans_choice('dashboard.items.used_in.companies', 1))->assertDontSee(__('dashboard.items.not_used'));
    itemPage(shopItem('Unused'))->assertSee(__('dashboard.items.not_used'));
});

it('finds items by name, ID, category and status', function () {
    shopItem('Rye Loaf')->update(['enabled' => false]);
    $list = fn (array $filters): Testable => Livewire::actingAs(catalogStaff())->test('pages::admin.items.index')->set($filters);

    $list(['search' => 'rye l'])->assertSee('Rye Loaf')->assertDontSee('Schrikhek');
    $list(['search' => 'CARBONNETWORK:SCHRIK'])->assertSee('Schrikhek')->assertDontSee('Rye Loaf');
    $list(['search' => 'yellow'])->assertSee(__('dashboard.items.none'));
    $list(['status' => 'off'])->assertSee('Rye Loaf')->assertDontSee('Schrikhek');
    $list(['category' => (string) itemCategory('utility')->id])->assertSee('Schrikhek')->assertDontSee('Rye Loaf');
    $list([])->assertSee('Rye Loaf')->call('gotoPage', 2)->assertDontSee('Rye Loaf');
});

it('creates and changes a category', function () {
    expectItemsChanged(2);
    categoryPage()->set(['key' => 'drinks', 'name' => 'Drinks', 'material' => 'potion'])->call('save')->assertHasNoErrors();
    $category = itemCategory('drinks');
    expect($category->only(['display_name', 'icon_material', 'created_by_user_uuid']))
        ->toBe(['display_name' => 'Drinks', 'icon_material' => 'POTION', 'created_by_user_uuid' => catalogStaff()->uuid]);

    categoryPage($category)->set(['key' => 'other', 'name' => 'Cold drinks'])->call('save')->assertHasNoErrors();
    categoryPage($category)->call('save')->assertHasNoErrors();
    expect($category->refresh()->only(['internal_key', 'display_name']))->toBe(['internal_key' => 'drinks', 'display_name' => 'Cold drinks'])
        ->and(AuditLog::query()->orderBy('id')->pluck('action')->all())->toBe(['item_category.created', 'item_category.changed']);
});

it('refuses a category that is not correct', function (array $values, string $field) {
    expectItemsChanged(0);
    categoryPage()->set(['key' => 'drinks', 'name' => 'Drinks', 'material' => 'POTION', ...$values])->call('save')->assertHasErrors($field);
})->with([
    'a key in use' => [['key' => 'food'], 'key'],
    'a key with spaces' => [['key' => 'cold drinks'], 'key'],
    'a name in use' => [['name' => 'FOOD'], 'name'],
    'a name with a color' => [['name' => '<red>Drinks'], 'name'],
    'an unknown icon' => [['material' => 'BOTTLE'], 'material'],
]);

it('moves the items of a category before deleting it', function () {
    $category = itemCategory('food');
    $count = $category->items()->count();
    $target = itemCategory('utility');
    expectItemsChanged(1);
    categoryPage($category)->call('delete')->assertHasErrors('target');
    categoryPage($category)->set('target', (string) $category->id)->call('delete')->assertHasErrors('target');
    categoryPage($category)->set('target', (string) $target->id)->call('delete')->assertHasNoErrors();

    expect(ItemCategory::query()->whereKey($category->id)->exists())->toBeFalse()
        ->and(catalogItem('starter_food')->category_id)->toBe($target->id);
    $log = AuditLog::query()->sole();
    expect($log->before)->toMatchArray(['name' => 'Food', 'items' => $count])->and($log->after)->toBe(['items_moved_to' => 'Utility']);
});

it('deletes an empty category', function () {
    $category = ItemCategory::query()->create(['internal_key' => 'empty', 'display_name' => 'Empty', 'icon_material' => 'PAPER']);
    categoryPage($category)->call('delete')->assertHasNoErrors();
    expect(ItemCategory::query()->whereKey($category->id)->exists())->toBeFalse();
});

it('keeps changed items when the seeders run again', function () {
    $this->seed(MiningSeeder::class);
    catalogItem('schrikhek')->update(['display_name' => '<red>Fence']);
    itemCategory('resources')->update(['display_name' => 'Ores']);
    $this->seed([ItemCatalogSeeder::class, MiningSeeder::class]);

    expect(catalogItem('schrikhek')->display_name)->toBe('<red>Fence')
        ->and(itemCategory('resources')->display_name)->toBe('Ores');
});

it('reads colors and styles like Cities', function () {
    expect(MiniMessage::parse('<gold>A<bold>B</gold>C<#FF8800>D<reset>E'))->toBe([
        ['text' => 'A', 'style' => 'color: #ffaa00'],
        ['text' => 'B', 'style' => 'color: #ffaa00; font-weight: 700'],
        ['text' => 'C', 'style' => ''],
        ['text' => 'D', 'style' => 'color: #ff8800'],
        ['text' => 'E', 'style' => ''],
    ]);
    foreach (['A < B', '<click:run_command:/op>A', '</red>A', '<red', '\\<red>A', "A\u{7}"] as $text) {
        expect(MiniMessage::isValid($text))->toBeFalse();
    }
});

it('knows the materials of the standard items', function () {
    $this->seed(MiningSeeder::class);
    $used = Item::query()->pluck('material')->merge(ItemCategory::query()->pluck('icon_material'));
    expect($used->diff(Materials::all())->all())->toBe([])->and(Materials::all())->not->toContain('AIR');
});
