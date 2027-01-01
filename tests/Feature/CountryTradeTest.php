<?php

use App\Actions\Shop\ChangeProducts;
use App\Actions\Shop\ManageStock;
use App\Actions\Wholesale\ChangeOrder;
use App\Actions\Wholesale\PlaceOrders;
use App\Actions\Wholesale\SaveDeliveryFee;
use App\Enums\DashboardPermission;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\Country;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\WholesaleOrder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

function tradeCountry(string $iso = 'NL', int $days = 1): Country
{
    return Country::query()->firstOrCreate(['iso' => $iso], [
        'name' => $iso === 'NL' ? 'Netherlands' : 'Norway', 'flag_code' => '\ue230', 'delivery_days' => $days,
    ]);
}

function tradeWholesaler(string $name, string $number, Country $country, ?string $fee = null): Company
{
    $company = Company::query()->create([
        'coc_number' => $number, 'name' => $name, 'company_type_id' => wholesaleType()->id, 'country_id' => $country->id,
        'owner_player_uuid' => shopPlayer("{$name}Boss")->uuid, 'delivery_fee' => $fee,
    ]);
    $company->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR', 'balance' => '0.00']);

    return $company;
}

/**
 * A Dutch bakery with 10 fish, a Norwegian wholesaler that sells fish for 2.00 and a Dutch one that receives orders for 5.00.
 *
 * @return array{Company, Company, Company} the buyer, the wholesaler and the receiver
 */
function tradeCompanies(): array
{
    $buyer = shop();
    $buyer->update(['country_id' => tradeCountry()->id]);
    $fish = shopProduct($buyer, 'Fish')->item;
    $fish->countries()->attach(tradeCountry('NO'));
    $exporter = tradeWholesaler('Fjord', '22222222', tradeCountry('NO'));
    $exporter->products()->create(['item_id' => $fish->id, 'base_price' => '2.00', 'price' => '2.00', 'stock' => 50]);

    return [$buyer, $exporter, tradeWholesaler('Mill', '33333333', tradeCountry(), '5.00')];
}

/** An order of 10 fish for 20.00, or 25.00 with a receiver. */
function foreignOrder(Company $buyer, Company $exporter, ?Company $receiver, ?string $total = null): WholesaleOrder
{
    return app(PlaceOrders::class)->handle(
        $buyer->owner, $buyer->id, [$exporter->products()->firstOrFail()->id => 10], $total ?? ($receiver ? '25.00' : '20.00'),
        (string) Str::uuid(), $receiver ? [$exporter->id => $receiver->id] : [],
    )->firstOrFail();
}

/** @return list<string> what Main of each company has */
function balances(Company ...$companies): array
{
    return array_map(fn (Company $company): string => $company->bankAccounts()->orderBy('id')->firstOrFail()->balance, array_values($companies));
}

it('lets staff choose where an item comes from', function () {
    $item = shopItem();
    $norway = tradeCountry('NO');
    tradeCountry();
    $page = Livewire::actingAs(shopStaff(DashboardPermission::ManageItems))->test('pages::admin.items.edit', ['item' => $item->id])
        ->assertSee('Norway')->set('countries', ['999'])->call('save')->assertHasErrors('countries.0')
        ->set('countries', [(string) $norway->id])->call('save')->assertHasNoErrors();
    expect($item->refresh()->countries->modelKeys())->toBe([$norway->id])
        ->and(AuditLog::query()->sole()->only('action', 'before', 'after'))
        ->toBe(['action' => 'item.changed', 'before' => [], 'after' => ['countries' => 'NO']])
        ->and($norway->isInUse())->toBeTrue();
    $page->call('save');
    expect(AuditLog::query()->count())->toBe(1);
    $page->set('countries', [])->call('save')->assertHasNoErrors();
    expect($item->countries()->exists())->toBeFalse();
});

it('has no origin for cards', function () {
    tradeCountry('NO');
    $card = shopItem('Card', ['account_reference' => 'company_id']);
    Livewire::actingAs(shopStaff(DashboardPermission::ManageItems))->test('pages::admin.items.edit', ['item' => $card->id])
        ->assertDontSee('Norway')->set('countries', [(string) tradeCountry('NO')->id])->call('save')->assertHasNoErrors();
    expect($card->countries()->exists())->toBeFalse();
});

it('lets staff set the delivery time of a country', function () {
    $country = tradeCountry();
    $page = Livewire::actingAs(shopStaff(DashboardPermission::ManageLists))->test('pages::admin.countries.edit', ['country' => $country->id])
        ->assertSet('deliveryDays', '1');
    foreach (['', '0', '31', 'a'] as $wrong) {
        $page->set('deliveryDays', $wrong)->call('save')->assertHasErrors('deliveryDays');
    }
    $page->set('deliveryDays', '3')->call('save')->assertHasNoErrors();
    expect($country->refresh()->delivery_days)->toBe(3);
});

it('only gives a wholesaler products from its own country', function () {
    [$buyer, $exporter, $receiver] = tradeCompanies();
    $fish = Item::query()->firstOrFail();
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageProducts);
    expect(fn () => app(ChangeProducts::class)->add($staff, $receiver->id, $fish->id, '1.00', true))
        ->toThrow(ValidationException::class, __('dashboard.trade.other_country'));
    $group = ItemGroup::query()->create(['name' => 'Food']);
    $group->items()->attach([$fish->id, shopItem('Cake')->id], ['base_price' => '1.00', 'is_sellable' => true]);
    expect(app(ChangeProducts::class)->addGroup($staff, $receiver->id, $group->id))->toBe([1, 1]);
    $page = fn (Company $company) => Livewire::actingAs($staff)->test('pages::admin.companies.products', ['company' => $company->id]);
    $page($receiver)->assertViewHas('items', fn ($items): bool => $items->isEmpty());

    // A shop can sell it. Products that do not fit stay.
    app(ChangeProducts::class)->add($staff, shop('Kiosk', '44444444')->id, $fish->id, '1.00', true);
    $page($exporter)->assertDontSee('Comes from');
    $exporter->update(['country_id' => tradeCountry()->id]);
    $page($exporter)->assertSee(__('dashboard.trade.does_not_fit', ['countries' => 'Norway']));
});

it('lets companies only get more of a foreign product by ordering it', function () {
    [$buyer, $exporter] = tradeCompanies();
    $product = $buyer->products()->firstOrFail();
    $stock = app(ManageStock::class);
    $error = __('dashboard.trade.only_by_order');
    expect(fn () => $stock->change($buyer->owner, $buyer->id, $product->id, true, 1, null))->toThrow(ValidationException::class, $error)
        ->and(fn () => $stock->count($buyer->owner, $buyer->id, [$product->id => 10], [$product->id => 11]))->toThrow(ValidationException::class, $error);
    $stock->change($buyer->owner, $buyer->id, $product->id, false, 1, null);
    $stock->count($buyer->owner, $buyer->id, [$product->id => 9], [$product->id => 8]);
    expect($product->refresh()->stock)->toBe(8);
    shopPage($buyer->owner, 'product', $buyer, ['product' => $product->id])->assertSee(__('dashboard.trade.stock_help', ['countries' => 'Norway']))
        ->assertDontSee(__('dashboard.shop.stock_changes.add'))->set('quantity', '2')->call('changeStock')->assertHasNoErrors();
    expect($product->refresh()->stock)->toBe(6);
    shopPage($buyer->owner, 'stock', $buyer)->assertSee(__('dashboard.trade.only_less'));

    $source = $exporter->products()->firstOrFail();
    $stock->change($exporter->owner, $exporter->id, $source->id, true, 5, null);
    expect($source->refresh()->stock)->toBe(55);
    foreach ([tradeCountry()->id, null] as $country) {
        $exporter->update(['country_id' => $country]);
        expect(fn () => $stock->change($exporter->owner, $exporter->id, $source->id, true, 5, null))->toThrow(ValidationException::class, $error);
    }
});

it('delivers an order to a wholesaler in the country of the buyer', function () {
    [$buyer, $exporter, $receiver] = tradeCompanies();
    tradeCountry()->update(['delivery_days' => 2]);
    $product = $exporter->products()->firstOrFail();
    $page = shopPage($buyer->owner, 'order-create', $buyer)->assertSee('(Norway)')->set("quantities.{$product->id}", '10')
        ->assertSee(__('dashboard.trade.collect_in', ['country' => 'Norway']))->assertViewHas('total', '20.00')
        ->set("receivers.{$exporter->id}", (string) $receiver->id)->assertViewHas('total', '25.00');
    $page->call('save', '20.00')->assertHasErrors('quantities')->call('save', '25.00')->assertHasNoErrors();
    $order = $buyer->purchases()->sole();
    expect($order->only('total', 'delivery_fee', 'receiver_company_id'))
        ->toBe(['total' => '20.00', 'delivery_fee' => '5.00', 'receiver_company_id' => $receiver->id])
        ->and(balances($buyer, $exporter, $receiver))->toBe(['75.00', '0.00', '0.00']);

    $seller = shopPage($exporter->owner, 'order', $exporter, ['order' => $order->id])->assertSee('€20.00')->assertDontSee('€25.00');
    $seller->call('markReady')->assertForbidden();
    $giver = fn () => shopPage($receiver->owner, 'order', $receiver, ['order' => $order->id]);
    $giver()->assertSee(['Bakery', '11111111'])->set('collector', $buyer->owner_player_uuid)->call('deliver')->assertHasErrors('order');
    shopPage($exporter->owner, 'order', $exporter, ['order' => $order->id])->call('ship')->assertHasNoErrors()->call('ship')->assertHasErrors('order');
    expect($order->refresh()->status())->toBe('shipped')->and((int) round($order->shipped_at->diffInDays($order->arrives_at)))->toBe(2)
        ->and(balances($buyer, $exporter, $receiver))->toBe(['75.00', '20.00', '0.00']);
    foreach ([$buyer, $exporter] as $company) {
        shopPage($company->owner, 'order', $company, ['order' => $order->id])->assertDontSee(__('dashboard.wholesale.cancel'))
            ->call('cancel')->assertHasErrors('order');
    }
    $this->travel(47)->hours();
    $giver()->assertDontSee(__('dashboard.wholesale.handover'))->set('collector', $buyer->owner_player_uuid)->call('deliver')->assertHasErrors('order');

    $this->travel(2)->hours();
    expect($order->refresh()->status())->toBe('arrived');
    expect(fn () => app(ChangeOrder::class)->deliver($exporter->owner, $exporter->id, $order->id, $buyer->owner_player_uuid))
        ->toThrow(AuthorizationException::class);
    $giver()->assertSee(__('dashboard.wholesale.handover'))->set('collector', $buyer->owner_player_uuid)->call('deliver')->assertHasNoErrors();
    expect($order->refresh()->status())->toBe('delivered')
        ->and(balances($buyer, $exporter, $receiver))->toBe(['75.00', '20.00', '5.00'])
        ->and([$buyer->products()->firstOrFail()->stock, $product->refresh()->stock])->toBe([20, 40])
        ->and($buyer->notifications()->orderBy('id')->get()->map(fn ($row) => $row->kind->value)->all())->toBe(['order_shipped', 'order_delivered'])
        ->and($receiver->notifications()->sole()->kind->value)->toBe('order_expected');
    shopPage($buyer->owner, 'show', $buyer)
        ->assertSee(__('dashboard.notifications.kinds.order_delivered', ['order' => $order->id, 'company' => 'Mill']))
        ->assertSee(__('dashboard.notifications.kinds.order_shipped', [
            'order' => $order->id, 'receiver' => 'Mill', 'time' => $order->arrives_at->format('d-m-Y H:i'),
        ]));
    shopPage($receiver->owner, 'orders', $receiver, ['deliveries' => true])->set('status', 'all')
        ->assertSee(['Bakery', '€5.00', __('dashboard.trade.from', ['company' => 'Fjord'])]);
});

it('lets the buyer collect an order abroad', function () {
    [$buyer, $exporter] = tradeCompanies();
    $order = foreignOrder($buyer, $exporter, null);
    expect(fn () => app(ChangeOrder::class)->ship($exporter->owner, $exporter->id, $order->id))->toThrow(AuthorizationException::class);
    app(ChangeOrder::class)->markReady($exporter->owner, $exporter->id, $order->id);
    app(ChangeOrder::class)->deliver($exporter->owner, $exporter->id, $order->id, $buyer->owner_player_uuid);
    expect(balances($buyer, $exporter))->toBe(['80.00', '20.00']);
});

it('gives the delivery costs back when an order is cancelled before it is sent', function () {
    [$buyer, $exporter, $receiver] = tradeCompanies();
    foreach ([$buyer, $exporter] as $company) {
        $order = foreignOrder($buyer, $exporter, $receiver);
        expect(fn () => app(ChangeOrder::class)->cancel($receiver->owner, $receiver->id, $order->id))->toThrow(AuthorizationException::class);
        app(ChangeOrder::class)->cancel($company->owner, $company->id, $order->id);
        expect(balances($buyer, $exporter, $receiver))->toBe(['100.00', '0.00', '0.00']);
    }
});

it('receives an order for free', function () {
    [$buyer, $exporter, $receiver] = tradeCompanies();
    $receiver->update(['delivery_fee' => '0']);
    $order = foreignOrder($buyer, $exporter, $receiver, '20.00');
    app(ChangeOrder::class)->ship($exporter->owner, $exporter->id, $order->id);
    $this->travel(25)->hours();
    app(ChangeOrder::class)->deliver($receiver->owner, $receiver->id, $order->id, $buyer->owner_player_uuid);
    expect(balances($buyer, $exporter, $receiver))->toBe(['80.00', '20.00', '0.00']);
});

it('refuses a receiver that is not allowed', function (Closure $break, string $field) {
    [$buyer, $exporter, $receiver] = tradeCompanies();
    $other = $break($buyer, $exporter, $receiver);
    expect(fn () => foreignOrder($buyer, $exporter, $other instanceof Company ? $other : $receiver, '25.00'))
        ->toThrow(function (ValidationException $exception) use ($field, $exporter): void {
            expect(array_key_first($exception->errors()))->toBe(str_replace('?', (string) $exporter->id, $field));
        });
    expect(WholesaleOrder::query()->exists())->toBeFalse()->and(CompanyBankTransaction::query()->exists())->toBeFalse();
})->with([
    'without delivery costs' => [fn ($buyer, $exporter, $receiver) => $receiver->update(['delivery_fee' => null]), 'receivers.?'],
    'in another country' => [fn ($buyer, $exporter, $receiver) => $receiver->update(['country_id' => $exporter->country_id]), 'receivers.?'],
    'not a wholesaler' => [fn ($buyer, $exporter, $receiver) => $receiver->update(['company_type_id' => companyType()->id]), 'receivers.?'],
    'the wholesaler itself' => [fn ($buyer, $exporter) => $exporter, 'receivers.?'],
    'an order in the own country' => [fn ($buyer, $exporter) => $exporter->update(['country_id' => $buyer->country_id]), 'receivers.?'],
    'a buyer without a country' => [fn ($buyer) => $buyer->update(['country_id' => null]), 'receivers.?'],
    'closed' => [fn ($buyer, $exporter, $receiver) => $receiver->update(['closed_at' => now()]), 'company'],
    'a higher price' => [fn ($buyer, $exporter, $receiver) => $receiver->update(['delivery_fee' => '5.01']), 'quantities'],
    'not enough money for the delivery' => [fn ($buyer) => $buyer->bankAccounts()->update(['balance' => '24.99']), 'quantities'],
]);

it('filters the offers by country', function () {
    [$buyer, $exporter, $receiver] = tradeCompanies();
    $receiver->products()->create(['item_id' => Item::query()->firstOrFail()->id, 'base_price' => '3.00', 'price' => '3.00', 'stock' => 5]);
    $names = fn ($offers): array => $offers->flatten()->pluck('company.name')->all();
    shopPage($buyer->owner, 'order-create', $buyer)->assertViewHas('offers', fn ($offers): bool => $names($offers) === ['Fjord', 'Mill'])
        ->set('country', (string) tradeCountry()->id)->assertViewHas('offers', fn ($offers): bool => $names($offers) === ['Mill'])
        ->set('quantities.'.$exporter->products()->firstOrFail()->id, '1')
        ->assertViewHas('offers', fn ($offers): bool => $names($offers) === ['Fjord', 'Mill']);
});

it('lets the owner and managers of a wholesaler set the delivery costs', function () {
    [$buyer, , $receiver] = tradeCompanies();
    $clerk = shopPlayer('MillClerk');
    $receiver->employees()->attach($clerk->uuid, ['role' => 'employee']);
    $page = shopPage($receiver->owner, 'settings', $receiver)->assertSet('deliveryFee', '5.00')
        ->set('deliveryFee', '-1')->call('saveDelivery')->assertHasErrors('deliveryFee')
        ->set('deliveryFee', '7,50')->call('saveDelivery')->assertHasNoErrors();
    expect($receiver->refresh()->delivery_fee)->toBe('7.50');
    $page->set('deliveryFee', '')->call('saveDelivery')->assertHasNoErrors();
    expect($receiver->refresh()->delivery_fee)->toBeNull();

    shopPage($buyer->owner, 'settings', $buyer)->assertDontSee(__('dashboard.trade.receive'));
    foreach ([[$buyer->owner, $buyer], [$clerk, $receiver], [$buyer->owner, $receiver]] as [$player, $company]) {
        expect(fn () => app(SaveDeliveryFee::class)->handle($player, $company->id, '1.00', '1.00'))->toThrow(AuthorizationException::class);
    }
});

it('keeps a receiver open while it has orders', function () {
    [$buyer, $exporter, $receiver] = tradeCompanies();
    $order = foreignOrder($buyer, $exporter, $receiver);
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    $close = fn () => Livewire::actingAs($staff)->test('pages::admin.companies.show', ['company' => $receiver->id])->call('close');
    $close()->assertHasErrors('company');

    // It still sees the order after it stops as a wholesaler, and others never do.
    $receiver->update(['company_type_id' => companyType()->id]);
    $this->actingAs($receiver->owner->accountLink->user)->get("/companies/{$receiver->id}")->assertSee(route('companies.deliveries', $receiver->id));
    $stranger = tradeWholesaler('Other', '55555555', tradeCountry(), '1.00');
    $this->actingAs($stranger->owner->accountLink->user)->get("/companies/{$stranger->id}/orders/{$order->id}")->assertNotFound();
    app(ChangeOrder::class)->cancel($buyer->owner, $buyer->id, $order->id);
    $close()->assertHasNoErrors();
});
