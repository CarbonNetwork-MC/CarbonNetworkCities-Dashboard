<?php

use App\Actions\Salaries\PaySalaries;
use App\Actions\Wholesale\ChangeOrder;
use App\Actions\Wholesale\PlaceOrders;
use App\Enums\DashboardPermission;
use App\Models\City;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanyEarning;
use App\Models\Country;
use App\Models\PersonalBankAccount;
use App\Models\Player;
use App\Models\Plot;
use App\Models\Region;
use App\Models\WholesaleOrder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/* A Wednesday, so the week is not over yet. */
beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->travelTo('2026-12-30 12:00:00');
});

/** A wholesaler with the owner "{name}Boss", the manager "{name}Chief" and the employees "{name}Driver" and "{name}Clerk". */
function deliverer(string $name, string $number, ?string $shopFee = '4.00', string $iso = 'NL', ?string $fee = null): Company
{
    $country = Country::query()->firstOrCreate(['iso' => $iso], ['name' => $iso, 'flag_code' => 'x']);
    $company = Company::query()->create([
        'coc_number' => $number, 'name' => $name, 'company_type_id' => wholesaleType()->id, 'country_id' => $country->id,
        'owner_player_uuid' => shopPlayer("{$name}Boss")->uuid, 'shop_delivery_fee' => $shopFee, 'delivery_fee' => $fee,
    ]);
    foreach (['Chief' => 'manager', 'Driver' => 'employee', 'Clerk' => 'employee'] as $person => $role) {
        $company->employees()->attach(shopPlayer($name.$person)->uuid, ['role' => $role]);
    }
    $company->bankAccounts()->create(['name' => 'Main', 'currency' => 'EUR', 'balance' => '0.00']);

    return $company;
}

/**
 * A Dutch bakery with a plot, and a wholesaler that sells bread for 2.00 and delivers for 4.00.
 *
 * @return array{Company, Company, Plot}
 */
function deliveryCompanies(): array
{
    $plot = createPlot();
    $buyer = shop();
    $buyer->update(['country_id' => $plot->region->city->country_id]);
    $plot->update(['owner_company_id' => $buyer->id]);
    $mill = deliverer('Mill', '22222222');
    $mill->products()->create(['item_id' => shopProduct($buyer)->item_id, 'base_price' => '2.00', 'price' => '2.00', 'stock' => 50]);

    return [$buyer, $mill, $plot];
}

/** An order of 10 bread for 20.00, and 4.00 for the delivery. */
function broughtOrder(Company $buyer, Company $wholesaler, Plot $plot, string $total = '24.00', ?Company $receiver = null): WholesaleOrder
{
    return app(PlaceOrders::class)->handle(
        $buyer->owner, $buyer->id, [$wholesaler->products()->firstOrFail()->id => 10], $total, (string) Str::uuid(),
        $receiver ? [$wholesaler->id => $receiver->id] : [], [$wholesaler->id => $plot->id],
    )->firstOrFail();
}

function person(string $username): Player
{
    return Player::query()->where('username', $username)->firstOrFail();
}

/** @return list<string> what Main of each company has */
function mains(Company ...$companies): array
{
    return array_map(fn (Company $company): string => $company->bankAccounts()->firstOrFail()->balance, array_values($companies));
}

it('brings an order to a plot of the buyer and pays the driver', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $product = $mill->products()->firstOrFail();
    shopPage($buyer->owner, 'order-create', $buyer)->set("quantities.{$product->id}", '10')->assertViewHas('total', '20.00')
        ->assertSee(__('dashboard.delivery.bring_to', ['plot' => 'AMS-001', 'region' => 'Centre']))
        ->set("plots.{$mill->id}", (string) $plot->id)->assertViewHas('total', '24.00')
        ->call('save', '20.00')->assertHasErrors('quantities')->call('save', '24.00')->assertHasNoErrors();
    $order = $buyer->purchases()->sole();
    expect($order->only('total', 'shop_delivery_fee', 'plot_id'))->toBe(['total' => '20.00', 'shop_delivery_fee' => '4.00', 'plot_id' => $plot->id])
        ->and(mains($buyer, $mill))->toBe(['76.00', '0.00']);

    $page = fn (string $name) => shopPage(person($name), 'order', $mill, ['order' => $order->id]);
    $page('MillDriver')->assertDontSee(__('dashboard.delivery.take_help'))->call('take')->assertHasErrors('order')
        ->call('markReady')->assertSee([__('dashboard.delivery.take_help'), 'AMS-001 (Centre)', '€24.00'])
        ->assertDontSee(__('dashboard.delivery.accepted_by'))->set('collector', $buyer->owner_player_uuid)->call('deliver')->assertHasErrors('order')
        ->call('take')->assertHasNoErrors()->assertSee([__('dashboard.delivery.accepted_by'), 'Seller']);
    expect($order->refresh()->status())->toBe('driving');

    // Someone else cannot take or hand over the order during the ride, and nobody can cancel it.
    $page('MillClerk')->assertDontSee([__('dashboard.delivery.accepted_by'), __('dashboard.delivery.give_back_help')])
        ->call('take')->assertHasErrors('order');
    $page('MillClerk')->set('collector', $buyer->owner_player_uuid)->call('deliver')->assertForbidden();
    foreach ([$buyer, $mill] as $company) {
        shopPage($company->owner, 'order', $company, ['order' => $order->id])->assertDontSee(__('dashboard.wholesale.cancel'))
            ->call('cancel')->assertHasErrors('order');
    }
    shopPage($buyer->owner, 'show', $buyer)->assertSee(__('dashboard.notifications.kinds.order_driving', [
        'order' => $order->id, 'company' => 'Mill', 'driver' => 'MillDriver', 'plot' => 'AMS-001',
    ]));
    shopPage(person('MillClerk'), 'orders', $mill, ['deliveries' => true])->assertSee(['AMS-001', 'MillDriver', '€24.00']);

    $page('MillDriver')->set('collector', person('MillClerk')->uuid)->call('deliver')->assertHasErrors('collector')
        ->set('collector', seller($buyer)->uuid)->call('deliver')->assertHasNoErrors()->call('deliver')->assertHasErrors('order');
    expect($order->refresh()->status())->toBe('delivered')->and($order->collected_by_player_uuid)->toBe(seller($buyer)->uuid)
        ->and(mains($buyer, $mill))->toBe(['76.00', '24.00'])
        ->and([$buyer->products()->firstOrFail()->stock, $product->refresh()->stock])->toBe([20, 40])
        ->and($mill->earnings()->sole()->only('player_uuid', 'amount', 'week_start', 'company_sale_id', 'wholesale_order_id'))->toBe([
            'player_uuid' => person('MillDriver')->uuid, 'amount' => '4.00', 'week_start' => '2026-12-28',
            'company_sale_id' => null, 'wholesale_order_id' => $order->id,
        ]);

    foreach (['MillDriver', 'MillBoss'] as $name) {
        shopPage(person($name), 'salaries', $mill)->assertSee([__('dashboard.salary.deliveries'), '€4.00']);
    }
    PersonalBankAccount::query()->create([
        'player_uuid' => person('MillDriver')->uuid, 'type' => 'checking', 'currency' => 'EUR', 'balance' => '0.00',
    ]);
    $this->travel(1)->weeks();
    app(PaySalaries::class)->handle($mill->owner, $mill->id, '2026-12-28');
    expect(mains($mill))->toBe(['20.00'])->and(PersonalBankAccount::query()->sole()->balance)->toBe('4.00');
});

it('lets the company keep the costs when someone without a salary drives', function (Closure $driver) {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $player = $driver($mill);
    $order = broughtOrder($buyer, $mill, $plot);
    $change = app(ChangeOrder::class);
    $change->markReady($player, $mill->id, $order->id);
    $change->take($player, $mill->id, $order->id);
    $change->deliver($player, $mill->id, $order->id, $buyer->owner_player_uuid);
    expect(mains($buyer, $mill))->toBe(['76.00', '24.00'])->and(CompanyEarning::query()->exists())->toBeFalse();
})->with([
    'the owner' => fn (Company $mill): Player => $mill->owner,
    'the CFO of the holding' => function (Company $mill): Player {
        $holding = Company::query()->create([
            'coc_number' => '99999999', 'name' => 'Group', 'owner_player_uuid' => $mill->owner_player_uuid,
            'company_type_id' => companyType('HOLDING', ['function' => 'holding'])->id,
        ]);
        $holding->employees()->attach(shopPlayer('Cfo')->uuid, ['role' => 'manager']);
        $mill->update(['holding_company_id' => $holding->id]);

        return person('Cfo');
    },
]);

it('lets the driver and managers give the ride back', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $order = broughtOrder($buyer, $mill, $plot);
    $change = app(ChangeOrder::class);
    $change->markReady(person('MillClerk'), $mill->id, $order->id);
    expect(fn () => $change->giveBack($mill->owner, $mill->id, $order->id))->toThrow(ValidationException::class);
    foreach (['MillDriver', 'MillChief', 'MillBoss'] as $name) {
        $change->take(person('MillDriver'), $mill->id, $order->id);
        expect(fn () => $change->giveBack(person('MillClerk'), $mill->id, $order->id))->toThrow(AuthorizationException::class)
            ->and(fn () => $change->giveBack($buyer->owner, $buyer->id, $order->id))->toThrow(AuthorizationException::class);
        shopPage(person($name), 'order', $mill, ['order' => $order->id])->assertSee(__('dashboard.delivery.give_back_help'))
            ->call('giveBack')->assertHasNoErrors()->assertSee(__('dashboard.delivery.take_help'));
        expect($order->refresh()->only('taken_at', 'driver_player_uuid'))->toBe(['taken_at' => null, 'driver_player_uuid' => null])
            ->and($buyer->notifications()->where('kind', 'order_driving')->exists())->toBeFalse();
    }

    // A driver who was fired cannot finish the ride, so a manager gives it back. The wholesaler can cancel again after that.
    $change->take(person('MillDriver'), $mill->id, $order->id);
    $mill->employees()->detach(person('MillDriver')->uuid);
    expect(fn () => $change->deliver(person('MillDriver'), $mill->id, $order->id, $buyer->owner_player_uuid))->toThrow(AuthorizationException::class);
    $change->giveBack(person('MillChief'), $mill->id, $order->id);
    $change->cancel($mill->owner, $mill->id, $order->id);
    expect(mains($buyer, $mill))->toBe(['100.00', '0.00']);
});

it('only lets people of the wholesaler bring an order that is brought', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $change = app(ChangeOrder::class);
    $order = broughtOrder($buyer, $mill, $plot);
    $collected = app(PlaceOrders::class)->handle(
        $buyer->owner, $buyer->id, [$mill->products()->firstOrFail()->id => 1], '2.00', (string) Str::uuid(),
    )->firstOrFail();
    foreach ([$order, $collected] as $row) {
        $change->markReady($mill->owner, $mill->id, $row->id);
    }
    expect($collected->shop_delivery_fee)->toBeNull()
        ->and(fn () => $change->take($mill->owner, $mill->id, $collected->id))->toThrow(AuthorizationException::class)
        ->and(fn () => $change->take($buyer->owner, $buyer->id, $order->id))->toThrow(AuthorizationException::class)
        ->and(fn () => $change->take($buyer->owner, $mill->id, $order->id))->toThrow(AuthorizationException::class)
        // An employee of the buyer has no CoC card, so they cannot collect an order.
        ->and(fn () => $change->deliver($mill->owner, $mill->id, $collected->id, seller($buyer)->uuid))->toThrow(ValidationException::class);
    shopPage($mill->owner, 'order', $mill, ['order' => $collected->id])->assertDontSee([__('dashboard.delivery.take_help'), __('dashboard.delivery.fee')]);
});

it('lets the receiver bring an order from another country', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $mill->update(['delivery_fee' => '5.00']);
    $fjord = deliverer('Fjord', '33333333', '9.00', 'NO');
    $fjord->products()->create(['item_id' => $buyer->products()->firstOrFail()->item_id, 'base_price' => '1.00', 'price' => '1.00', 'stock' => 50]);
    $product = $fjord->products()->firstOrFail();

    // The plot is in the Netherlands, so only the receiver can bring it. Another choice of receiver clears the plot.
    shopPage($buyer->owner, 'order-create', $buyer)->set("quantities.{$product->id}", '10')->assertDontSee(__('dashboard.delivery.title'))
        ->set("receivers.{$fjord->id}", (string) $mill->id)->set("plots.{$fjord->id}", (string) $plot->id)->assertViewHas('total', '19.00')
        ->set("receivers.{$fjord->id}", '')->assertSet('plots', [])->assertViewHas('total', '10.00');
    expect(fn () => broughtOrder($buyer, $fjord, $plot, '19.00'))->toThrow(ValidationException::class, __('dashboard.delivery.cannot_bring'));

    $order = broughtOrder($buyer, $fjord, $plot, '19.00', $mill);
    $change = app(ChangeOrder::class);
    $change->ship($fjord->owner, $fjord->id, $order->id);
    expect(fn () => $change->take(person('MillDriver'), $mill->id, $order->id))->toThrow(ValidationException::class);
    $this->travel(25)->hours();
    expect(fn () => $change->take($fjord->owner, $fjord->id, $order->id))->toThrow(AuthorizationException::class);
    $change->take(person('MillDriver'), $mill->id, $order->id);
    shopPage($fjord->owner, 'order', $fjord, ['order' => $order->id])->assertSee('€10.00')->assertDontSee(['€4.00', '€19.00', __('dashboard.delivery.give_back_help')]);
    $change->deliver(person('MillDriver'), $mill->id, $order->id, seller($buyer)->uuid);
    expect(mains($buyer, $fjord, $mill))->toBe(['81.00', '10.00', '9.00'])->and($mill->earnings()->sole()->amount)->toBe('4.00')
        ->and($order->refresh()->amountFor($mill))->toBe('9.00');
});

it('gives the delivery costs back when an order is cancelled', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    foreach ([$buyer, $mill] as $company) {
        $order = broughtOrder($buyer, $mill, $plot);
        app(ChangeOrder::class)->cancel($company->owner, $company->id, $order->id);
        expect(mains($buyer, $mill))->toBe(['100.00', '0.00']);
    }
});

it('brings an order for free, also when the plot is gone', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $mill->update(['shop_delivery_fee' => '0']);
    $order = broughtOrder($buyer, $mill, $plot, '20.00');
    $mill->update(['shop_delivery_fee' => null]);
    $plot->delete();
    $change = app(ChangeOrder::class);
    $change->markReady($mill->owner, $mill->id, $order->id);
    shopPage(person('MillDriver'), 'order', $mill, ['order' => $order->id])->assertSee(__('dashboard.delivery.plot_gone'))
        ->call('take')->set('collector', seller($buyer)->uuid)->call('deliver')->assertHasNoErrors();
    expect(mains($buyer, $mill))->toBe(['80.00', '20.00'])->and(CompanyEarning::query()->exists())->toBeFalse();
});

it('refuses a plot or price that is not allowed', function (Closure $break, string $field) {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $break($buyer, $mill, $plot);
    expect(fn () => broughtOrder($buyer, $mill, $plot))->toThrow(function (ValidationException $exception) use ($field, $mill): void {
        expect(array_key_first($exception->errors()))->toBe(str_replace('?', (string) $mill->id, $field));
    });
    expect(WholesaleOrder::query()->exists())->toBeFalse()->and(CompanyBankTransaction::query()->exists())->toBeFalse();
})->with([
    'no delivery' => [fn ($buyer, $mill) => $mill->update(['shop_delivery_fee' => null]), 'plots.?'],
    'a plot of someone else' => [fn ($buyer, $mill, $plot) => $plot->update(['owner_company_id' => $mill->id]), 'plots.?'],
    'a wholesaler without a country' => [fn ($buyer, $mill) => $mill->update(['country_id' => null]), 'plots.?'],
    'a plot in another country' => [function ($buyer, $mill, $plot) {
        $norway = Country::query()->create(['iso' => 'NO', 'name' => 'Norway', 'flag_code' => 'x']);
        $oslo = City::query()->create(['name' => 'oslo', 'display_name' => 'Oslo', 'country_id' => $norway->id]);
        Region::query()->whereKey($plot->region_id)->update(['city_id' => $oslo->id]);
    }, 'plots.?'],
    'a higher price' => [fn ($buyer, $mill) => $mill->update(['shop_delivery_fee' => '4.01']), 'quantities'],
    'not enough money for the delivery' => [fn ($buyer) => $buyer->bankAccounts()->update(['balance' => '23.99']), 'quantities'],
]);

it('keeps the field of a plot that is not possible anymore', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $page = shopPage($buyer->owner, 'order-create', $buyer)->set('quantities.'.$mill->products()->firstOrFail()->id, '10')
        ->set("plots.{$mill->id}", (string) $plot->id);
    $mill->update(['shop_delivery_fee' => null]);
    $page->call('save', '24.00')->assertHasErrors("plots.{$mill->id}")->assertSee(__('dashboard.delivery.cannot_bring'))
        ->set("plots.{$mill->id}", '')->call('save', '20.00')->assertHasNoErrors();
    expect($buyer->purchases()->sole()->isBrought())->toBeFalse();
});

it('lets the owner and managers of a wholesaler set the costs', function () {
    [, $mill] = deliveryCompanies();
    shopPage(person('MillChief'), 'settings', $mill)->assertSet('shopDeliveryFee', '4.00')
        ->set('shopDeliveryFee', 'a')->call('saveDelivery')->assertHasErrors('shopDeliveryFee')
        ->set('shopDeliveryFee', '6,50')->call('saveDelivery')->assertHasNoErrors();
    expect($mill->refresh()->only('shop_delivery_fee', 'delivery_fee'))->toBe(['shop_delivery_fee' => '6.50', 'delivery_fee' => null]);
    shopPage(person('MillChief'), 'settings', $mill)->set('shopDeliveryFee', '')->call('saveDelivery')->assertHasNoErrors();
    expect($mill->refresh()->shop_delivery_fee)->toBeNull();
});

it('keeps a company open during a ride and until the driver is paid', function () {
    [$buyer, $mill, $plot] = deliveryCompanies();
    $order = broughtOrder($buyer, $mill, $plot);
    $change = app(ChangeOrder::class);
    $change->markReady($mill->owner, $mill->id, $order->id);
    $change->take(person('MillDriver'), $mill->id, $order->id);
    $staff = shopStaff(DashboardPermission::ViewCompanies, DashboardPermission::ManageCompanies);
    $close = fn () => Livewire::actingAs($staff)->test('pages::admin.companies.show', ['company' => $mill->id])->call('close');
    $close()->assertSee(__('dashboard.companies.has_orders'));
    $change->deliver(person('MillDriver'), $mill->id, $order->id, $buyer->owner_player_uuid);
    $close()->assertSee(__('dashboard.companies.has_salaries'));
});
