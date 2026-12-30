<?php

use App\Actions\Shop\CreateSale;
use App\Actions\Shop\FinishSale;
use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanyProduct;
use App\Models\CompanySale;
use App\Models\CompanyStockChange;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemGroup;
use App\Models\Player;
use App\Models\User;
use App\Support\Money;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function shopPlayer(string $username): Player
{
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username]);
    $player->accountLink()->create(['user_uuid' => User::factory()->create()->uuid]);

    return $player;
}

function shopStaff(DashboardPermission ...$permissions): User
{
    return shopPlayer('Clerk')->accountLink->user->givePermissionTo($permissions);
}

/** Has the owner "Boss" and the employee "Seller". */
function shop(string $name = 'Bakery', string $number = '11111111'): Company
{
    $suffix = $name === 'Bakery' ? '' : '2';
    $company = Company::query()->create([
        'coc_number' => $number, 'name' => $name, 'owner_player_uuid' => shopPlayer("Boss{$suffix}")->uuid,
    ]);
    $company->employees()->attach(shopPlayer("Seller{$suffix}")->uuid, ['role' => 'employee']);
    $company->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR', 'balance' => '100.00']);

    return $company;
}

/** @param  array<string, mixed>  $data */
function shopItem(string $name = 'Bread', array $data = []): Item
{
    $category = ItemCategory::query()->firstOrCreate(['internal_key' => 'food'], ['display_name' => 'Food', 'icon_material' => 'BREAD']);

    return Item::query()->create([
        'internal_id' => 'carbonnetwork:'.Str::slug($name), 'category_id' => $category->id,
        'display_name' => "<yellow>{$name}", 'material' => 'BREAD', 'data' => $data,
    ])->refresh();
}

function shopProduct(Company $company, string $name = 'Bread', string $price = '2.50', int $stock = 10): CompanyProduct
{
    return $company->products()->create([
        'item_id' => shopItem($name)->id, 'base_price' => $price, 'price' => $price, 'stock' => $stock,
    ])->refresh();
}

function seller(Company $company): Player
{
    return $company->employees()->where('username', 'like', 'Seller%')->firstOrFail();
}

/** @param  array<string, mixed>  $parameters */
function shopPage(Player $player, string $page, Company $company, array $parameters = []): Testable
{
    return Livewire::actingAs($player->accountLink->user)
        ->test("pages::companies.{$page}", ['company' => (string) $company->id, ...array_map(strval(...), $parameters)]);
}

/** The player who buys in the tests. */
function customer(string $username = 'Buyer'): Player
{
    return Player::query()->firstWhere('username', $username)
        ?? Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username]);
}

function sale(Company $company, CompanyProduct $product, int $quantity = 2, ?Player $player = null, string $customer = 'Buyer'): CompanySale
{
    customer($customer);

    return app(CreateSale::class)
        ->handle($player ?? seller($company), $company->id, $customer, [$product->id => $quantity], (string) Str::uuid());
}

function pinPayment(Company $company, string $amount, ?Player $player = null, string $type = 'payment_received'): CompanyBankTransaction
{
    return $company->bankAccounts()->firstOrFail()->transactions()->create([
        'type' => $type, 'amount' => $amount, 'balance_after' => '100.00', 'idempotency_key' => (string) Str::uuid(),
        'player_uuid' => ($player ?? seller($company))->uuid, 'description' => 'PIN',
    ]);
}

it('calculates with exact cents', function (string $amount, int $cents) {
    expect(Money::toCents(Money::normalize($amount)))->toBe($cents);
})->with([['0', 0], ['1', 100], ['1,5', 150], ['0.05', 5], ['19.99', 1999], ['99999999.99', 9999999999]]);

it('writes cents as an amount', function () {
    expect([Money::fromCents(0), Money::fromCents(5), Money::fromCents(1999)])->toBe(['0.00', '0.05', '19.99']);
});

it('only lets staff with the permission choose products', function () {
    $company = shop();
    $product = shopProduct($company);
    $staff = shopStaff(DashboardPermission::ViewCompanies);
    $group = ItemGroup::query()->create(['name' => 'Shop']);
    $this->actingAs($staff)->get("/admin/companies/{$company->id}/products")->assertOk()
        ->assertSee('Bread')->assertDontSee(__('dashboard.shop.add_product'));
    foreach (["/admin/companies/{$company->id}/products/{$product->id}", '/admin/item-groups', '/admin/item-groups/create', "/admin/item-groups/{$group->id}"] as $page) {
        $this->get($page)->assertForbidden();
    }

    foreach (['add', 'addGroup'] as $action) {
        Livewire::actingAs($staff)->test('pages::admin.companies.products', ['company' => $company->id])->call($action)->assertForbidden();
    }
    foreach (['save', 'remove'] as $action) {
        Livewire::actingAs($staff)->test('pages::admin.companies.product', ['company' => $company->id, 'product' => $product->id])
            ->call($action)->assertForbidden();
    }
    foreach (['save', 'delete'] as $action) {
        Livewire::actingAs($staff)->test('pages::admin.groups.edit', ['group' => $group->id])->call($action)->assertForbidden();
    }
    expect($company->products()->count())->toBe(1)->and($group->exists())->toBeTrue();
});

it('gives a company a product with the advised price', function () {
    $company = shop();
    $bread = shopItem();
    $cash = shopItem('Note', ['cash' => ['cents' => 500]]);
    $page = Livewire::actingAs(shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageProducts))
        ->test('pages::admin.companies.products', ['company' => $company->id])->assertSee('Bread')->assertDontSee('Note');

    foreach (['', '-1', '1.005', '123456789'] as $price) {
        $page->set(['itemId' => (string) $bread->id, 'basePrice' => $price])->call('add')->assertHasErrors('basePrice');
    }
    $page->set(['itemId' => (string) $cash->id, 'basePrice' => '1'])->call('add')->assertHasErrors('itemId');
    $page->set(['itemId' => (string) $bread->id, 'basePrice' => '2,50'])->call('add')->assertHasNoErrors();
    $page->set(['itemId' => (string) $bread->id, 'basePrice' => '3'])->call('add')->assertHasErrors('itemId');

    $product = $company->products()->sole();
    expect($product->only('item_id', 'base_price', 'price', 'is_sellable', 'stock'))
        ->toBe(['item_id' => $bread->id, 'base_price' => '2.50', 'price' => '2.50', 'is_sellable' => true, 'stock' => 0])
        ->and(AuditLog::query()->sole()->only('action', 'subject_type', 'subject', 'after'))->toBe([
            'action' => 'company_product.added', 'subject_type' => 'company_product', 'subject' => 'Bakery: Bread',
            'after' => ['base_price' => '2.50', 'is_sellable' => true],
        ]);

    $company->update(['closed_at' => now()]);
    $page->set(['itemId' => (string) shopItem('Cake')->id, 'basePrice' => '1'])->call('add')->assertHasErrors('company');
});

it('lets staff change and remove a product', function () {
    $company = shop();
    $product = shopProduct($company);
    $product->update(['price' => '4.00']);
    $page = Livewire::actingAs(shopStaff(DashboardPermission::ManageProducts))
        ->test('pages::admin.companies.product', ['company' => $company->id, 'product' => $product->id]);

    $page->call('save');
    expect(AuditLog::query()->exists())->toBeFalse();
    $page->set(['basePrice' => '3', 'isSellable' => false])->call('save')->assertHasNoErrors();
    expect($product->refresh()->only('base_price', 'price', 'is_sellable'))
        ->toBe(['base_price' => '3.00', 'price' => '4.00', 'is_sellable' => false])
        ->and(AuditLog::query()->sole()->only('before', 'after'))->toBe([
            'before' => ['base_price' => '2.50', 'is_sellable' => true], 'after' => ['base_price' => '3.00', 'is_sellable' => false],
        ]);

    $page->call('remove')->assertHasErrors('product');
    $product->update(['is_sellable' => true]);
    $sale = sale($company, $product, 10);
    expect($product->refresh()->stock)->toBe(0);
    $page->call('remove')->assertHasErrors('product');
    $sale->update(['paid_at' => now()]);
    $page->call('remove')->assertHasNoErrors()->assertRedirect("/admin/companies/{$company->id}/products");
    expect($company->products()->exists())->toBeFalse()->and($company->stockChanges()->count())->toBe(1);
});

it('saves a group of items and copies it to a company', function () {
    $company = shop();
    $bread = shopProduct($company)->item;
    $cake = shopItem('Cake');
    $old = shopItem('Old');
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageProducts);
    $row = fn (Item $item, string $price, bool $sellable = true): array => [
        'item_id' => (string) $item->id, 'base_price' => $price, 'is_sellable' => $sellable,
    ];
    $page = Livewire::actingAs($staff)->test('pages::admin.groups.edit')->call('addRow')->assertCount('rows', 2);

    $page->set(['name' => '', 'rows' => []])->call('save')->assertHasErrors(['name', 'rows']);
    $page->set(['name' => 'Bakery', 'rows' => [$row($bread, '1'), $row($bread, 'x')]])->call('save')
        ->assertHasErrors(['rows.1.item_id', 'rows.1.base_price']);
    $page->set('rows', [$row($bread, '9'), $row($cake, '12,5', false), $row($old, '1')])->call('save')->assertHasNoErrors();
    $group = ItemGroup::query()->sole();
    Livewire::test('pages::admin.groups.edit')->set(['name' => 'bakery', 'rows' => [$row($cake, '1')]])->call('save')->assertHasErrors('name');
    Livewire::test('pages::admin.groups.edit', ['group' => $group->id])->assertSet('rows.1.base_price', '12.50')
        ->call('save')->assertHasNoErrors();
    expect(AuditLog::query()->pluck('action')->all())->toBe(['item_group.created']);

    // The company has bread already, and an item that was turned off is skipped.
    $old->update(['enabled' => false]);
    $products = Livewire::test('pages::admin.companies.products', ['company' => $company->id]);
    $products->set('groupId', (string) $group->id)->call('addGroup')->assertHasNoErrors();
    $products->set('groupId', (string) $group->id)->call('addGroup')->assertHasNoErrors();
    $products->set('groupId', '999')->call('addGroup')->assertHasErrors('groupId');
    expect($company->products()->orderBy('id')->get()->map->only('item_id', 'price', 'is_sellable')->all())->toBe([
        ['item_id' => $bread->id, 'price' => '2.50', 'is_sellable' => true],
        ['item_id' => $cake->id, 'price' => '12.50', 'is_sellable' => false],
    ]);

    Livewire::test('pages::admin.groups.edit', ['group' => $group->id])->call('removeRow', 0)->call('save')->assertHasNoErrors();
    expect($group->items()->count())->toBe(2);
    Livewire::test('pages::admin.groups.edit', ['group' => $group->id])->call('delete')->assertRedirect('/admin/item-groups');
    expect(ItemGroup::query()->exists())->toBeFalse()->and($company->products()->count())->toBe(2);
});

it('shows every page only to those who may open it', function () {
    $company = shop();
    $product = shopProduct($company);
    $sale = sale($company, $product);
    $other = shop('Garage', '22222222');
    $base = "/companies/{$company->id}";
    $shared = ["{$base}/products", "{$base}/sales", "{$base}/sales/create", "{$base}/sales/{$sale->id}"];

    foreach ([...$shared, "{$base}/products/{$product->id}", "{$base}/stock"] as $page) {
        $this->actingAs($company->owner->accountLink->user)->get($page)->assertOk()->assertSee('Bakery');
        $this->actingAs($other->owner->accountLink->user)->get($page)->assertNotFound();
    }
    foreach ($shared as $page) {
        $this->actingAs(seller($company)->accountLink->user)->get($page)->assertOk();
    }
    $this->get("{$base}/products/{$product->id}")->assertNotFound();
    $this->get("{$base}/stock")->assertNotFound();

    // Through the own company.
    $this->actingAs($other->owner->accountLink->user);
    $this->get("/companies/{$other->id}/products/{$product->id}")->assertNotFound();
    $this->get("/companies/{$other->id}/sales/{$sale->id}")->assertNotFound();

    // Employees only see their own sales.
    $colleague = shopPlayer('Colleague');
    $company->employees()->attach($colleague->uuid, ['role' => 'employee']);
    $this->actingAs($colleague->accountLink->user)->get("{$base}/sales/{$sale->id}")->assertNotFound();
    $this->get("{$base}/sales")->assertSee(__('dashboard.shop.no_sales'));
});

it('lets managers choose the price and the limits', function () {
    $company = shop();
    $product = shopProduct($company);
    $sale = sale($company, $product);
    $page = shopPage($company->owner, 'product', $company, ['product' => $product->id])->assertSet('price', '2.50');

    $page->set(['price' => 'free', 'warning' => '-1'])->call('save')->assertHasErrors(['price', 'warning']);
    $page->set(['price' => '3,75', 'preferred' => '20', 'warning' => '5', 'critical' => '6'])->call('save')->assertHasErrors('critical');
    $page->set('critical', '2')->call('save')->assertHasNoErrors();
    expect($product->refresh()->only('price', 'base_price', 'preferred_stock', 'warning_stock', 'critical_stock'))
        ->toBe(['price' => '3.75', 'base_price' => '2.50', 'preferred_stock' => 20, 'warning_stock' => 5, 'critical_stock' => 2])
        ->and($sale->items()->sole()->price)->toBe('2.50')->and($sale->refresh()->total)->toBe('5.00');

    $levels = [];
    foreach ([6, 5, 2, 0] as $stock) {
        $product->stock = $stock;
        $levels[] = $product->stockLevel();
    }
    expect($levels)->toBe(['ok', 'low', 'critical', 'critical']);

    // Someone who is no longer a manager loses the page at once.
    $company->update(['owner_player_uuid' => null]);
    $page->call('save')->assertForbidden();
});

it('changes the stock with a history and never below zero', function () {
    $company = shop();
    $product = shopProduct($company, stock: 0);
    $page = shopPage($company->owner, 'product', $company, ['product' => $product->id]);

    foreach (['', '0', '-5', '1.5', '1000001'] as $quantity) {
        $page->set('quantity', $quantity)->call('changeStock')->assertHasErrors('quantity');
    }
    $page->set(['quantity' => '10', 'note' => 'From the mill'])->call('changeStock')->assertHasNoErrors();
    $page->set(['quantity' => '1000000'])->call('changeStock')->assertHasErrors('quantity');
    $page->set(['change' => 'take', 'quantity' => '11'])->call('changeStock')->assertHasErrors('quantity');
    $page->set('quantity', '3')->call('changeStock')->assertHasNoErrors()->assertSee(['From the mill', '-3']);

    expect($product->refresh()->stock)->toBe(7)
        ->and(CompanyStockChange::query()->orderBy('id')->get()
            ->map(fn ($row) => [$row->reason->value, $row->quantity, $row->stock_after, $row->note, $row->player->username])->all())
        ->toBe([['added', 10, 10, 'From the mill', 'Boss'], ['removed', -3, 7, null, 'Boss']]);
});

it('creates a sale with the prices of the server', function () {
    $company = shop();
    $bread = shopProduct($company, price: '0.35');
    $cake = shopProduct($company, 'Cake', '12.99', 3);
    shopProduct($company, 'Secret')->update(['is_sellable' => false]);
    $page = shopPage(seller($company), 'sell', $company)->assertSee('Bread')->assertDontSee('Secret');

    $page->call('save')->assertHasErrors(['customer', 'quantities']);
    $page->set(['customer' => 'Nobody', 'quantities' => [$bread->id => '1']])->call('save')->assertHasErrors('customer');
    customer();
    $page->set('customer', ' Buyer ');
    $page->set('quantities', [$bread->id => '1', $cake->id => '-1'])->call('save')->assertHasErrors("quantities.{$cake->id}");
    $page->set('quantities', [$bread->id => '1', $cake->id => '4'])->call('save')->assertHasErrors('quantities');
    // Nothing is stored when one product is sold out.
    expect($bread->refresh()->stock)->toBe(10)->and(CompanySale::query()->exists())->toBeFalse();

    $page->set('quantities', [$bread->id => '3', $cake->id => '2'])->assertSee('€27.03');
    $page->set('search', 'cak')->assertSee('Bread')->call('save')->assertHasNoErrors();
    $sale = CompanySale::query()->sole();
    $page->assertRedirect("/companies/{$company->id}/sales/{$sale->id}");
    expect($sale->total)->toBe('27.03')->and($sale->status())->toBe('open')->and($sale->seller->username)->toBe('Seller')->and($sale->customer->username)->toBe('Buyer')
        ->and($sale->items()->orderBy('id')->get()->map->only('item_id', 'quantity', 'price')->all())->toBe([
            ['item_id' => $bread->item_id, 'quantity' => 3, 'price' => '0.35'],
            ['item_id' => $cake->item_id, 'quantity' => 2, 'price' => '12.99'],
        ])
        ->and([$bread->refresh()->stock, $cake->refresh()->stock])->toBe([7, 1]);
});

it('refuses a product of another company, one that is not for sale and a free sale', function () {
    $company = shop();
    $foreign = shopProduct(shop('Garage', '22222222'), 'Tyre');
    $hidden = shopProduct($company, 'Hidden');
    $disabled = shopProduct($company, 'Disabled');
    $free = shopProduct($company, 'Free', '0.00');
    $page = shopPage(seller($company), 'sell', $company)->set('customer', customer()->username);
    $hidden->update(['is_sellable' => false]);
    $disabled->item->update(['enabled' => false]);

    foreach ([$foreign, $hidden, $disabled, $free] as $product) {
        $page->set('quantities', [$product->id => '1'])->call('save')->assertHasErrors('quantities');
    }
    expect(CompanySale::query()->exists())->toBeFalse()->and(CompanyStockChange::query()->exists())->toBeFalse();
});

it('stores the same sale once and only for people who work there', function () {
    $company = shop();
    $product = shopProduct($company);
    $create = app(CreateSale::class);
    $request = (string) Str::uuid();
    customer();

    $first = $create->handle(seller($company), $company->id, 'Buyer', [$product->id => 2], $request);
    $second = $create->handle(seller($company), $company->id, 'Buyer', [$product->id => 2], $request);
    expect($second->is($first))->toBeTrue()->and($product->refresh()->stock)->toBe(8);

    expect(fn () => $create->handle(shopPlayer('Stranger'), $company->id, 'Buyer', [$product->id => 1], (string) Str::uuid()))
        ->toThrow(AuthorizationException::class);
    expect($product->refresh()->stock)->toBe(8);
});

it('links a payment to one sale only', function () {
    $company = shop();
    $product = shopProduct($company);
    $first = sale($company, $product);
    $second = sale($company, $product);
    $payment = pinPayment($company, '5.00');
    $page = shopPage(seller($company), 'sale', $company, ['sale' => $first->id])->assertSee(['/pin set Buyer 5.00', __('dashboard.shop.link_payment')]);

    $page->call('pay', $payment->id)->assertHasNoErrors()->assertDontSee(__('dashboard.shop.link_payment'));
    $page->call('pay', $payment->id)->assertHasErrors('sale');
    $page->call('cancel')->assertHasErrors('sale');
    expect($first->refresh()->status())->toBe('paid')->and($first->payment->is($payment))->toBeTrue()
        ->and($product->refresh()->stock)->toBe(6);

    shopPage(seller($company), 'sale', $company, ['sale' => $second->id])
        ->assertSee(__('dashboard.shop.waiting'))->call('pay', $payment->id)->assertHasErrors('sale');
    expect($second->refresh()->status())->toBe('open');
});

it('refuses payments that do not belong to the sale', function () {
    $company = shop();
    $sale = sale($company, shopProduct($company));
    $garage = shop('Garage', '22222222');
    $byOwner = pinPayment($company, '5.00', $company->owner);
    $wrong = [
        pinPayment($company, '4.99'),
        pinPayment($company, '5.00', type: 'deposit'),
        pinPayment($garage, '5.00'),
        $byOwner,
    ];
    $page = shopPage(seller($company), 'sale', $company, ['sale' => $sale->id])->assertSee(__('dashboard.shop.waiting'));
    foreach ($wrong as $payment) {
        $page->call('pay', $payment->id)->assertHasErrors('sale');
    }
    expect($sale->refresh()->status())->toBe('open');

    // The owner may use every payment, and the customer may pay more.
    $more = pinPayment($company, '7.50', $company->owner);
    shopPage($company->owner, 'sale', $company, ['sale' => $sale->id])->call('pay', $more->id)
        ->assertHasNoErrors()->assertSee(['€5.00', '€7.50']);
    expect($sale->refresh()->status())->toBe('paid');
});

it('puts the items back when a sale is cancelled', function () {
    $company = shop();
    $product = shopProduct($company);
    $sale = sale($company, $product, 4);
    $colleague = shopPlayer('Colleague');
    $company->employees()->attach($colleague->uuid, ['role' => 'employee']);
    $page = shopPage(seller($company), 'sale', $company, ['sale' => $sale->id]);

    $page->call('cancel')->assertHasNoErrors()->call('cancel')->assertHasErrors('sale');
    $page->call('pay', pinPayment($company, '10.00')->id)->assertHasErrors('sale');
    expect($sale->refresh()->status())->toBe('cancelled')->and($product->refresh()->stock)->toBe(10)
        ->and($company->stockChanges()->orderBy('id')->get()->map(fn ($row) => [$row->reason->value, $row->quantity, $row->stock_after, $row->company_sale_id])->all())
        ->toBe([['sale', -4, 6, $sale->id], ['sale_cancelled', 4, 10, $sale->id]]);

    foreach (['open' => false, 'paid' => false, 'cancelled' => true, 'all' => true] as $status => $visible) {
        $list = shopPage($company->owner, 'sales', $company)->set('status', $status);
        $visible ? $list->assertSee("#{$sale->id}") : $list->assertDontSee("#{$sale->id}");
    }
});

it('counts the stock of all products at once', function () {
    $company = shop();
    $bread = shopProduct($company);
    $cake = shopProduct($company, 'Cake', stock: 3);
    $pie = shopProduct($company, 'Pie');
    $page = shopPage($company->owner, 'stock', $company)->assertSet("counts.{$bread->id}", '10');

    $page->call('save')->assertNoRedirect();
    $page->set("counts.{$bread->id}", '')->call('save')->assertHasErrors("counts.{$bread->id}");
    $page->set(["counts.{$bread->id}" => '25', "counts.{$cake->id}" => '-1'])->call('save')->assertHasErrors("counts.{$cake->id}");
    expect(CompanyStockChange::query()->exists())->toBeFalse();

    // A sale while the form was open would be lost, so nothing is saved until the manager has seen it.
    sale($company, $cake, 1);
    $page->set("counts.{$cake->id}", '0')->call('save')->assertHasErrors("counts.{$cake->id}")
        ->assertSee(__('dashboard.shop.stock_moved', ['stock' => 2]));
    expect($bread->refresh()->stock)->toBe(10);
    $page->call('save')->assertHasNoErrors()->assertRedirect("/companies/{$company->id}/products");

    expect([$bread->refresh()->stock, $cake->refresh()->stock, $pie->refresh()->stock])->toBe([25, 0, 10])
        ->and($company->stockChanges()->whereNull('company_sale_id')->orderBy('id')->get()
            ->map(fn ($row) => [$row->item_id, $row->reason->value, $row->quantity, $row->stock_after])->all())
        ->toBe([[$bread->item_id, 'added', 15, 25], [$cake->item_id, 'removed', -2, 0]]);
});

it('ignores products of another company and refuses employees when counting', function () {
    $company = shop();
    shopProduct($company);
    $foreign = shopProduct(shop('Garage', '22222222'), 'Tyre');
    $page = shopPage($company->owner, 'stock', $company);
    $page->set("counts.{$foreign->id}", '99')->call('save')->assertHasNoErrors();
    expect($foreign->refresh()->stock)->toBe(10);

    $company->update(['owner_player_uuid' => null]);
    $page->call('save')->assertForbidden();
});

it('shows the last seven days on the page of the company', function () {
    $company = shop();
    $bread = shopProduct($company, stock: 100);
    $cake = shopProduct($company, 'Cake', '12.99');
    $empty = shopProduct($company, 'Pie', stock: 0);
    $pay = function (CompanySale $sale, string $amount) use ($company): void {
        app(FinishSale::class)->pay($company->owner, $company->id, $sale->id, pinPayment($company, $amount)->id);
    };

    shopPage($company->owner, 'show', $company)->assertViewHas('week', [
        'revenue' => '0.00', 'sales' => 0, 'customer' => null, 'best' => null, 'worst' => null,
    ]);

    $old = sale($company, $bread, 50, customer: 'Former');
    $pay($old, '125.00');
    $old->update(['paid_at' => now()->subDays(8)]);
    $pay(sale($company, $bread, 5), '20.00');
    shopPage($company->owner, 'show', $company)->assertViewHas('week', fn (array $week): bool => $week['worst'] === null);
    $pay(sale($company, $cake, 1, customer: 'Rich'), '12.99');
    $pay(sale($company, $cake, 1, customer: 'Rich'), '12.99');
    sale($company, $bread, 30);

    // What a customer paid extra, old sales and open sales do not count.
    shopPage($company->owner, 'show', $company)
        ->assertViewHas('week', [
            'revenue' => '38.48', 'sales' => 3, 'customer' => ['name' => 'Rich', 'amount' => '25.98'],
            'best' => ['name' => 'Bread', 'quantity' => 5, 'amount' => '12.50'],
            'worst' => ['name' => 'Cake', 'quantity' => 2, 'amount' => '25.98'],
        ])
        ->assertViewHas('products', fn ($products): bool => $products->first()->is($empty))
        ->assertSee(['€38.48', '€100.00', 'Seller']);
    shopPage(seller($company), 'show', $company)
        ->assertSee(['Rich', 'Bread', 'Boss', 'Seller'])
        ->assertDontSee(['€38.48', '€25.98', '€100.00', __('dashboard.shop.week.revenue')]);
});

it('shows the pages of the open company in the sidebar', function () {
    $company = shop();
    $stock = route('companies.stock', $company->id);
    $sales = route('companies.sales', $company->id);

    $this->actingAs($company->owner->accountLink->user)->get('/companies')->assertDontSee($sales);
    $this->get("/companies/{$company->id}")->assertSee([$sales, $stock]);
    $this->actingAs(seller($company)->accountLink->user)->get("/companies/{$company->id}")->assertSee($sales)->assertDontSee($stock);
});

it('removes and restores the tables', function () {
    $migration = require database_path('migrations/2026_12_31_000031_create_shop_tables.php');
    $migration->down();
    expect(Schema::hasTable('company_products'))->toBeFalse();
    $migration->up();
    expect(Schema::hasTable('company_stock_changes'))->toBeTrue();
})->skip(fn (): bool => DB::getDriverName() !== 'sqlite', 'MariaDB would commit the transaction of the test');
