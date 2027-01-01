<?php

use App\Actions\Shop\CreateSale;
use App\Enums\CompanyFunction;
use App\Enums\DashboardPermission;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanyProduct;
use App\Models\CompanySale;
use App\Models\CompanyType;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Player;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/* What the tests of shops and salaries share. */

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

/** @param  array<string, mixed>  $values */
function companyType(string $code = 'FOOD', array $values = []): CompanyType
{
    return CompanyType::query()->firstOrCreate(['code' => $code], [
        'name' => ucfirst(strtolower($code)), 'function' => CompanyFunction::Regular, 'fee' => '500.00', 'plot_types' => ['store'], ...$values,
    ])->refresh();
}

function wholesaleType(): CompanyType
{
    return companyType('WHOLESALE', ['function' => CompanyFunction::Wholesale, 'fee' => '0', 'sells_everything' => true]);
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

function pinPayment(Company $company, string $amount, ?Player $player = null, string $type = 'payment_received', string $payer = 'Buyer'): CompanyBankTransaction
{
    return $company->bankAccounts()->firstOrFail()->transactions()->create([
        'type' => $type, 'amount' => $amount, 'balance_after' => '100.00', 'idempotency_key' => (string) Str::uuid(),
        'player_uuid' => ($player ?? seller($company))->uuid, 'description' => 'PIN',
        'data' => ['pin_console_id' => 1, 'customer_player_uuid' => customer($payer)->uuid],
    ]);
}
