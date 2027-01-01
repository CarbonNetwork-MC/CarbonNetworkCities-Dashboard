<?php

use App\Actions\Shop\ManageStock;
use App\Actions\Wholesale\ChangeOrder;
use App\Actions\Wholesale\PlaceOrders;
use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanyProduct;
use App\Models\Country;
use App\Models\Player;
use App\Models\WholesaleOrder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

/** Sells the same bread as the bakery, for 2.00. */
function wholesaler(Company $buyer, string $name = 'Mill', string $number = '22222222', string $price = '2.00'): Company
{
    $company = Company::query()->create([
        'coc_number' => $number, 'name' => $name, 'company_type_id' => wholesaleType()->id, 'owner_player_uuid' => shopPlayer("{$name}Boss")->uuid,
    ]);
    $company->employees()->attach(shopPlayer("{$name}Clerk")->uuid, ['role' => 'employee']);
    $company->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR', 'balance' => '0.00']);
    $company->products()->create([
        'item_id' => $buyer->products()->firstOrFail()->item_id, 'base_price' => $price, 'price' => $price, 'stock' => 50,
    ]);

    return $company;
}

function breadShop(): Company
{
    $company = shop();
    shopProduct($company);

    return $company;
}

/** @param  array<int, int>  $quantities  by the ID of the product */
function placeOrders(Company $buyer, array $quantities, string $total, ?Player $player = null, ?string $request = null): WholesaleOrder
{
    return app(PlaceOrders::class)
        ->handle($player ?? $buyer->owner, $buyer->id, $quantities, $total, $request ?? (string) Str::uuid())->firstOrFail();
}

function breadOf(Company $company): CompanyProduct
{
    return $company->products()->firstOrFail();
}

/** An order of 10 bread for 20.00. */
function breadOrder(Company $buyer, Company $wholesaler): WholesaleOrder
{
    return placeOrders($buyer, [breadOf($wholesaler)->id => 10], '20.00');
}

function mainBalance(Company $company): string
{
    return $company->bankAccounts()->orderBy('id')->firstOrFail()->balance;
}

it('orders at several wholesalers with one form', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $farm = wholesaler($buyer, 'Farm', '33333333', '1.50');
    $page = shopPage($buyer->owner, 'order-create', $buyer)->assertSeeInOrder(['Farm', '€1.50', 'Mill', '€2.00'])
        ->call('save', '0.00')->assertHasErrors('quantities')
        ->set('quantities.'.breadOf($mill)->id, '10')->set('quantities.'.breadOf($farm)->id, '4')->assertViewHas('total', '26.00');
    $page->call('save', '25.99')->assertHasErrors('quantities');
    expect(WholesaleOrder::query()->exists())->toBeFalse();
    $page->call('save', '26.00')->assertHasNoErrors()->assertRedirect(route('companies.orders', $buyer->id));
    $page->call('save', '26.00');

    expect($buyer->purchases()->orderBy('id')->get()->pluck('total', 'wholesaler.name')->all())->toEqualCanonicalizing(['Mill' => '20.00', 'Farm' => '6.00'])
        ->and([mainBalance($buyer), mainBalance($mill), mainBalance($farm)])->toBe(['74.00', '0.00', '0.00'])
        ->and([breadOf($mill)->stock, breadOf($farm)->stock, breadOf($buyer)->stock])->toBe([40, 46, 10])
        ->and($buyer->bankAccounts()->firstOrFail()->transactions()->orderBy('id')->get()->map(fn ($row) => [$row->type->value, $row->player_uuid])->unique()->all())
        ->toBe([['payment', $buyer->owner_player_uuid]])
        ->and($mill->stockChanges()->sole()->only('quantity', 'stock_after'))->toBe(['quantity' => -10, 'stock_after' => 40]);
    // Each wholesaler only sees its own order.
    $order = $mill->deliveries()->sole();
    shopPage($farm->owner, 'orders', $farm, ['deliveries' => true])->assertDontSee("#{$order->id} ·");
    $this->actingAs($farm->owner->accountLink->user)->get("/companies/{$farm->id}/orders/{$order->id}")->assertNotFound();
});

it('refuses an order that is not allowed', function (Closure $break, string $field) {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $cake = shopProduct($mill, 'Cake', '1.00');
    $result = $break($buyer, $mill, $cake);
    $quantities = is_array($result) ? $result : [breadOf($mill)->id => 10];

    expect(fn () => placeOrders($buyer, $quantities, '20.00'))->toThrow(function (ValidationException $exception) use ($field, $mill): void {
        expect(array_key_first($exception->errors()))->toBe(str_replace('?', (string) breadOf($mill)->id, $field));
    });
    expect(WholesaleOrder::query()->exists())->toBeFalse()->and(CompanyBankTransaction::query()->exists())->toBeFalse()
        ->and(breadOf($mill)->stock)->toBeLessThanOrEqual(50)->and($mill->stockChanges()->exists())->toBeFalse();
})->with([
    'nothing' => [fn () => [], 'quantities'],
    'an item that the buyer does not sell' => [fn ($buyer, $mill, $cake) => [$cake->id => 20], 'quantities'],
    'the own products' => [function ($buyer) {
        $buyer->update(['company_type_id' => wholesaleType()->id]);

        return [breadOf($buyer)->id => 8];
    }, 'quantities'],
    'not a wholesaler' => [fn ($buyer, $mill) => $mill->update(['company_type_id' => companyType()->id]), 'quantities'],
    'a closed wholesaler' => [fn ($buyer, $mill) => $mill->update(['closed_at' => now()]), 'company'],
    'not sellable' => [fn ($buyer, $mill) => breadOf($mill)->update(['is_sellable' => false]), 'quantities'],
    'too many' => [fn ($buyer, $mill) => breadOf($mill)->update(['max_per_order' => 9]), 'quantities.?'],
    'not enough stock' => [fn ($buyer, $mill) => breadOf($mill)->update(['stock' => 9]), 'quantities.?'],
    'a higher price' => [fn ($buyer, $mill) => breadOf($mill)->update(['price' => '2.01']), 'quantities'],
    'free' => [fn ($buyer, $mill) => breadOf($mill)->update(['price' => '0']), 'quantities'],
    'not enough money' => [fn ($buyer) => $buyer->bankAccounts()->update(['balance' => '19.99']), 'quantities'],
]);

it('hands over an order and only then pays the wholesaler', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $clerk = Player::query()->firstWhere('username', 'MillClerk');
    $manager = shopPlayer('Manager');
    $buyer->employees()->attach($manager->uuid, ['role' => 'manager']);
    $order = breadOrder($buyer, $mill);
    breadOf($mill)->update(['price' => '9.00']);

    $page = shopPage($clerk, 'order', $mill, ['order' => $order->id])->assertSee(['Bakery', '11111111', '€20.00'])
        ->assertDontSee(__('dashboard.wholesale.cancel'))
        ->set('collector', $manager->uuid)->call('deliver')->assertHasErrors('order')
        ->call('markReady')->assertHasNoErrors()->assertSee(['Boss', 'Manager'])
        ->call('markReady')->assertHasErrors('order');
    expect(mainBalance($mill))->toBe('0.00');
    foreach (['', seller($buyer)->uuid, $clerk->uuid] as $wrong) {
        $page->set('collector', $wrong)->call('deliver')->assertHasErrors('collector');
    }
    $page->set('collector', $manager->uuid)->call('deliver')->assertHasNoErrors()->call('deliver')->assertHasErrors('order');

    expect([mainBalance($mill), mainBalance($buyer)])->toBe(['20.00', '80.00'])
        ->and([breadOf($mill)->stock, breadOf($buyer)->stock])->toBe([40, 20])
        ->and($order->refresh()->status())->toBe('delivered')->and($order->collected_by_player_uuid)->toBe($manager->uuid)
        ->and($order->delivered_by_player_uuid)->toBe($clerk->uuid)
        ->and($buyer->stockChanges()->sole()->reason->value)->toBe('order_delivered');
    shopPage($buyer->owner, 'order', $buyer, ['order' => $order->id])->assertSee('Manager')
        ->call('cancel')->assertHasErrors('order');
    shopPage($buyer->owner, 'product', $buyer, ['product' => breadOf($buyer)->id])->assertSee("#{$order->id}");
});

it('returns the money and the items when an order is cancelled', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    foreach ([$buyer, $mill] as $company) {
        $order = breadOrder($buyer, $mill);
        shopPage($company->owner, 'order', $company, ['order' => $order->id])->call('cancel')->assertHasNoErrors()
            ->call('cancel')->assertHasErrors('order');
        expect($order->refresh()->status())->toBe('cancelled')->and(mainBalance($buyer))->toBe('100.00')
            ->and(breadOf($mill)->stock)->toBe(50);
    }

    // Only the wholesaler can cancel an order that is ready.
    $order = breadOrder($buyer, $mill);
    app(ChangeOrder::class)->markReady($mill->owner, $mill->id, $order->id);
    shopPage($buyer->owner, 'order', $buyer, ['order' => $order->id])->assertDontSee(__('dashboard.wholesale.cancel'))
        ->call('cancel')->assertHasErrors('order');
    app(ChangeOrder::class)->cancel($mill->owner, $mill->id, $order->id);
    expect(mainBalance($buyer))->toBe('100.00')->and(mainBalance($mill))->toBe('0.00')
        ->and(CompanyBankTransaction::query()->where('type', 'refund')->count())->toBe(3);
});

it('checks who may do what with an order', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $clerk = Player::query()->firstWhere('username', 'MillClerk');
    $quantities = [breadOf($mill)->id => 10];
    expect(fn () => placeOrders($buyer, $quantities, '20.00', seller($buyer)))->toThrow(AuthorizationException::class);
    expect(fn () => placeOrders($buyer, $quantities, '20.00', $mill->owner))->toThrow(AuthorizationException::class);

    $order = breadOrder($buyer, $mill);
    $action = app(ChangeOrder::class);
    foreach ([
        fn () => $action->markReady($buyer->owner, $buyer->id, $order->id),
        fn () => $action->markReady($buyer->owner, $mill->id, $order->id),
        fn () => $action->deliver($buyer->owner, $buyer->id, $order->id, $buyer->owner_player_uuid),
        fn () => $action->cancel($clerk, $mill->id, $order->id),
        fn () => $action->cancel(seller($buyer), $buyer->id, $order->id),
        fn () => $action->cancel($mill->owner, $buyer->id, $order->id),
    ] as $attempt) {
        expect($attempt)->toThrow(AuthorizationException::class);
    }

    $this->actingAs(seller($buyer)->accountLink->user);
    foreach (['orders', 'orders/create', "orders/{$order->id}"] as $path) {
        $this->get("/companies/{$buyer->id}/{$path}")->assertNotFound();
    }
    $this->actingAs($clerk->accountLink->user)->get("/companies/{$mill->id}/deliveries")->assertOk()->assertSee('Bakery');
    $this->actingAs($buyer->owner->accountLink->user)->get("/companies/{$buyer->id}/orders")->assertOk()->assertSee('Mill');
    $this->get("/companies/{$buyer->id}")->assertDontSee(route('companies.deliveries', $buyer->id));
});

it('finishes open orders after a company stops as a wholesaler', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $order = breadOrder($buyer, $mill);
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    $country = Country::query()->create(['iso' => 'NL', 'name' => 'Netherlands', 'flag_code' => 'nl']);
    Livewire::actingAs($staff)->test('pages::admin.companies.show', ['company' => $mill->id])
        ->set(['type' => (string) companyType()->id, 'country' => (string) $country->id])->call('setType')->call('setType')->assertHasNoErrors();
    expect($mill->refresh()->isWholesaler())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'company.type_set')->sole()->only('subject', 'before', 'after'))->toBe([
            'subject' => 'Mill', 'before' => ['type' => 'WHOLESALE', 'country' => null], 'after' => ['type' => 'FOOD', 'country' => 'Netherlands'],
        ]);

    shopPage($buyer->owner, 'order-create', $buyer)->assertSee(__('dashboard.wholesale.no_offers'));
    $this->actingAs($mill->owner->accountLink->user)->get("/companies/{$mill->id}")->assertSee(route('companies.deliveries', $mill->id));
    app(ChangeOrder::class)->markReady($mill->owner, $mill->id, $order->id);
    app(ChangeOrder::class)->deliver($mill->owner, $mill->id, $order->id, $buyer->owner_player_uuid);
    expect(mainBalance($mill))->toBe('20.00');
});

it('keeps companies and products while there are open orders', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $order = breadOrder($buyer, $mill);
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies, DashboardPermission::ManageProducts);
    foreach ([$buyer, $mill] as $company) {
        breadOf($company)->update(['stock' => 0]);
        Livewire::actingAs($staff)->test('pages::admin.companies.show', ['company' => $company->id])
            ->call('close')->assertHasErrors('company')->assertSee(__('dashboard.companies.has_orders'));
        Livewire::actingAs($staff)->test('pages::admin.companies.product', ['company' => $company->id, 'product' => breadOf($company)->id])
            ->call('remove')->assertHasErrors('product');
    }

    app(ChangeOrder::class)->cancel($buyer->owner, $buyer->id, $order->id);
    $buyer->bankAccounts()->update(['balance' => 0]);
    Livewire::actingAs($staff)->test('pages::admin.companies.show', ['company' => $buyer->id])->call('close')->assertHasNoErrors();
});

it('lets a wholesaler limit the quantity per order', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $product = breadOf($mill);
    $page = shopPage($mill->owner, 'product', $mill, ['product' => $product->id])->assertSee(__('dashboard.wholesale.max_per_order'))
        ->set('maxPerOrder', '0')->call('save')->assertHasErrors('maxPerOrder')
        ->set('maxPerOrder', '64')->call('save')->assertHasNoErrors();
    expect($product->refresh()->max_per_order)->toBe(64);
    $page->set('maxPerOrder', '')->call('save')->assertHasNoErrors();
    expect($product->refresh()->max_per_order)->toBeNull();
    shopPage($buyer->owner, 'product', $buyer, ['product' => breadOf($buyer)->id])->assertDontSee(__('dashboard.wholesale.max_per_order'));
});

it('keeps one notification per product until the stock is fine', function () {
    $company = shop();
    $product = shopProduct($company, stock: 20);
    $stock = app(ManageStock::class);
    $stock->saveSettings($company->owner, $company->id, $product->id, '2.50', 20, 10, 5);
    expect($company->notifications()->exists())->toBeFalse();
    $kind = fn (): ?string => $company->notifications()->first()?->kind->value;

    $stock->change($company->owner, $company->id, $product->id, false, 10, null);
    expect($kind())->toBe('stock_low');
    shopPage($company->owner, 'show', $company)->assertSee(__('dashboard.notifications.kinds.stock_low', ['item' => 'Bread']))
        ->call('read', $company->notifications()->sole()->id)->assertSee(__('dashboard.notifications.read_by', ['player' => 'Boss']));
    // The same level stays read, and a worse one is new again.
    $stock->change($company->owner, $company->id, $product->id, false, 1, null);
    expect($company->notifications()->sole()->read_at)->not->toBeNull();
    $stock->change($company->owner, $company->id, $product->id, false, 9, null);
    expect($kind())->toBe('stock_empty')->and($company->notifications()->sole()->read_at)->toBeNull();
    $stock->change($company->owner, $company->id, $product->id, true, 11, null);
    expect($kind())->toBeNull();
    $stock->saveSettings($company->owner, $company->id, $product->id, '2.50', 20, 15, 12);
    expect($kind())->toBe('stock_critical');
});

it('tells both companies about an order', function () {
    $buyer = breadShop();
    $mill = wholesaler($buyer);
    $kinds = fn (Company $company): array => $company->notifications()->whereNotNull('wholesale_order_id')->orderBy('id')->get()->map(fn ($row) => $row->kind->value)->all();
    $order = breadOrder($buyer, $mill);
    app(ChangeOrder::class)->markReady($mill->owner, $mill->id, $order->id);
    app(ChangeOrder::class)->deliver($mill->owner, $mill->id, $order->id, $buyer->owner_player_uuid);
    app(ChangeOrder::class)->cancel($buyer->owner, $buyer->id, breadOrder($buyer, $mill)->id);

    expect($kinds($mill))->toBe(['order_placed', 'order_placed', 'order_cancelled'])->and($kinds($buyer))->toBe(['order_ready', 'order_delivered']);
    shopPage($mill->owner, 'show', $mill)->assertSee(__('dashboard.notifications.kinds.order_placed', ['company' => 'Bakery', 'order' => $order->id]))
        ->call('read');
    expect($mill->notifications()->whereNull('read_at')->exists())->toBeFalse();
    $this->travel(8)->days();
    shopPage($mill->owner, 'show', $mill)->assertSee(__('dashboard.notifications.none'))->call('read');
    expect($mill->notifications()->exists())->toBeFalse()->and($buyer->notifications()->count())->toBe(2);
});

it('lets staff send a message to the owner and managers', function () {
    $company = shop();
    $page = Livewire::actingAs(shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::MessageCompanies))
        ->test('pages::admin.companies.show', ['company' => $company->id])->assertDontSee(__('dashboard.wholesale.set'));
    $page->set('message', '  ')->call('sendMessage')->assertHasErrors('message')
        ->set('message', str_repeat('a', 501))->call('sendMessage')->assertHasErrors('message')
        ->set('message', '<b>Clean the shop</b>')->call('sendMessage')->assertHasNoErrors()->assertSet('message', '');
    expect(AuditLog::query()->where('action', 'company.message_sent')->sole()->only('subject', 'after'))
        ->toBe(['subject' => 'Bakery', 'after' => ['message' => '<b>Clean the shop</b>']]);

    shopPage($company->owner, 'show', $company)->assertSee('<b>Clean the shop</b>');
    shopPage(seller($company), 'show', $company)->assertDontSee('Clean the shop')->call('read')->assertForbidden();
});

it('needs a permission for messages', function () {
    $company = shop();
    Livewire::actingAs(shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies))
        ->test('pages::admin.companies.show', ['company' => $company->id])->set('message', 'Hello')
        ->call('sendMessage')->assertForbidden();
    expect($company->notifications()->exists())->toBeFalse();
});
