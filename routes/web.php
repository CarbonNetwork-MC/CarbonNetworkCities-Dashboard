<?php

use App\Enums\DashboardPermission;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');
Route::post('/locale', LocaleController::class)->name('locale.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');

    Route::middleware('throttle:accounts')->group(function (): void {
        Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
        Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
        Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
    });
});

Route::middleware(['auth', 'auth.session'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::livewire('/link', 'pages::link')->name('link.create');
    Route::livewire('/profile', 'pages::profile')->name('profile.edit');

    // Every other page needs a linked player.
    Route::middleware('linked')->group(function (): void {
        Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');
        Route::livewire('/progression', 'pages::progression')->name('progression');
        Route::livewire('/accounts', 'pages::accounts.index')->name('accounts.index');
        Route::livewire('/accounts/{account}', 'pages::accounts.show')->whereNumber('account')->name('accounts.show');
        Route::livewire('/companies', 'pages::companies.index')->name('companies.index');
        Route::livewire('/companies/apply', 'pages::companies.apply')->name('companies.apply');
        Route::livewire('/companies/{company}', 'pages::companies.show')->whereNumber('company')->name('companies.show');
        Route::livewire('/companies/{company}/accounts/{account}', 'pages::companies.account')
            ->whereNumber(['company', 'account'])->name('companies.account');
        Route::prefix('companies/{company}')->name('companies.')->whereNumber('company')->group(function (): void {
            Route::livewire('/products', 'pages::companies.products')->name('products');
            Route::livewire('/products/{product}', 'pages::companies.product')->whereNumber('product')->name('product');
            Route::livewire('/holding', 'pages::companies.holding')->name('holding');
            Route::livewire('/stock', 'pages::companies.stock')->name('stock');
            Route::livewire('/salaries', 'pages::companies.salaries')->name('salaries');
            Route::livewire('/settings', 'pages::companies.settings')->name('settings');
            Route::livewire('/orders', 'pages::companies.orders')->name('orders');
            Route::livewire('/orders/create', 'pages::companies.order-create')->name('order-create');
            Route::livewire('/orders/{order}', 'pages::companies.order')->whereNumber('order')->name('order');
            Route::livewire('/deliveries', 'pages::companies.orders')->defaults('deliveries', true)->name('deliveries');
            Route::livewire('/sales', 'pages::companies.sales')->name('sales');
            Route::livewire('/sales/create', 'pages::companies.sell')->name('sell');
            Route::livewire('/sales/{sale}', 'pages::companies.sale')->whereNumber('sale')->name('sale');
        });

        Route::redirect('/grants', '/admin/grants');

        // AdminMenu shows these pages in the sidebar.
        Route::prefix('admin')->name('admin.')->group(function (): void {
            Route::get('/', AdminController::class)->name('index');
            Route::middleware('can:'.DashboardPermission::ViewUsers->value)->name('users.')->group(function (): void {
                Route::livewire('/users', 'pages::admin.users.index')->name('index');
                Route::livewire('/users/{user}', 'pages::admin.users.show')->whereUuid('user')->name('show');
            });
            Route::middleware('can:'.DashboardPermission::ManageRoles->value)->name('roles.')->group(function (): void {
                Route::livewire('/roles', 'pages::admin.roles.index')->name('index');
                Route::livewire('/roles/create', 'pages::admin.roles.edit')->name('create');
                Route::livewire('/roles/{role}', 'pages::admin.roles.edit')->whereUuid('role')->name('edit');
            });
            Route::middleware('can:'.DashboardPermission::ViewPlayers->value)->name('players.')->group(function (): void {
                Route::livewire('/players', 'pages::admin.players.index')->name('index');
                Route::livewire('/players/{player}', 'pages::admin.players.show')->whereUuid('player')->name('show');
            });
            Route::livewire('/grants', 'pages::admin.grants')
                ->middleware('can:'.DashboardPermission::ViewGrants->value)->name('grants');
            Route::middleware('can:'.DashboardPermission::ManageRegions->value)->group(function (): void {
                Route::livewire('/cities', 'pages::admin.cities.index')->name('cities.index');
                Route::livewire('/cities/create', 'pages::admin.cities.edit')->name('cities.create');
                Route::livewire('/cities/{city}', 'pages::admin.cities.edit')->whereNumber('city')->name('cities.edit');
                Route::livewire('/regions', 'pages::admin.regions.index')->name('regions.index');
                Route::livewire('/regions/{region}', 'pages::admin.regions.edit')->whereNumber('region')->name('regions.edit');
            });
            Route::middleware('can:'.DashboardPermission::ViewPlots->value)->name('plots.')->group(function (): void {
                Route::livewire('/plots', 'pages::admin.plots.index')->name('index');
                Route::livewire('/plots/{plot}', 'pages::admin.plots.show')->whereNumber('plot')->name('show');
            });
            Route::middleware('can:'.DashboardPermission::ViewCompanies->value)->name('companies.')->group(function (): void {
                Route::livewire('/companies', 'pages::admin.companies.index')->name('index');
                Route::livewire('/companies/create', 'pages::admin.companies.create')
                    ->middleware('can:'.DashboardPermission::ManageCompanies->value)->name('create');
                Route::livewire('/companies/{company}', 'pages::admin.companies.show')->whereNumber('company')->name('show');
                Route::livewire('/companies/{company}/products', 'pages::admin.companies.products')
                    ->whereNumber('company')->name('products');
                Route::livewire('/companies/{company}/products/{product}', 'pages::admin.companies.product')
                    ->middleware('can:'.DashboardPermission::ManageProducts->value)
                    ->whereNumber(['company', 'product'])->name('product');
            });
            Route::middleware('can:'.DashboardPermission::ReviewApplications->value)->name('applications.')->group(function (): void {
                Route::livewire('/applications', 'pages::admin.applications.index')->name('index');
                Route::livewire('/applications/{application}', 'pages::admin.applications.show')
                    ->whereNumber('application')->name('show');
            });
            Route::middleware('can:'.DashboardPermission::ManageCompanyTypes->value)->name('types.')->group(function (): void {
                Route::livewire('/company-types', 'pages::admin.types.index')->name('index');
                Route::livewire('/company-types/create', 'pages::admin.types.edit')->name('create');
                Route::livewire('/company-types/{type}', 'pages::admin.types.edit')->whereNumber('type')->name('edit');
            });
            Route::middleware('can:'.DashboardPermission::ManageProducts->value)->name('groups.')->group(function (): void {
                Route::livewire('/item-groups', 'pages::admin.groups.index')->name('index');
                Route::livewire('/item-groups/create', 'pages::admin.groups.edit')->name('create');
                Route::livewire('/item-groups/{group}', 'pages::admin.groups.edit')->whereNumber('group')->name('edit');
            });
            Route::middleware('can:'.DashboardPermission::ViewAccounts->value)->name('accounts.')->group(function (): void {
                Route::livewire('/accounts', 'pages::admin.accounts.index')->name('index');
                Route::livewire('/accounts/create', 'pages::admin.accounts.create')
                    ->middleware('can:'.DashboardPermission::OpenAccounts->value)->name('create');
                Route::livewire('/accounts/{kind}/{account}', 'pages::admin.accounts.show')
                    ->whereIn('kind', ['personal', 'company'])->whereNumber('account')->name('show');
            });
            Route::livewire('/consoles', 'pages::admin.consoles')
                ->middleware('can:'.DashboardPermission::ManagePinConsoles->value)->name('consoles');
            Route::middleware('can:'.DashboardPermission::ManageItems->value)->group(function (): void {
                Route::livewire('/items', 'pages::admin.items.index')->name('items.index');
                Route::livewire('/items/create', 'pages::admin.items.edit')->name('items.create');
                Route::livewire('/items/{item}', 'pages::admin.items.edit')->whereNumber('item')->name('items.edit');
                Route::livewire('/item-categories', 'pages::admin.categories.index')->name('categories.index');
                Route::livewire('/item-categories/create', 'pages::admin.categories.edit')->name('categories.create');
                Route::livewire('/item-categories/{category}', 'pages::admin.categories.edit')
                    ->whereNumber('category')->name('categories.edit');
            });
            Route::middleware('can:'.DashboardPermission::ManageProgression->value)->group(function (): void {
                Route::livewire('/mines', 'pages::admin.mines.index')->name('mines.index');
                Route::livewire('/mines/{mine}', 'pages::admin.mines.edit')->whereNumber('mine')->name('mines.edit');
                Route::livewire('/ores', 'pages::admin.ores')->name('ores');
                Route::livewire('/sell-prices', 'pages::admin.prices')->name('prices');
                Route::livewire('/progression', 'pages::admin.progression')->name('progression');
            });
            Route::middleware('can:'.DashboardPermission::ManageLists->value)->group(function (): void {
                Route::livewire('/colors', 'pages::admin.colors.index')->name('colors.index');
                Route::livewire('/colors/create', 'pages::admin.colors.edit')->name('colors.create');
                Route::livewire('/colors/{color}', 'pages::admin.colors.edit')->whereNumber('color')->name('colors.edit');
                Route::livewire('/countries', 'pages::admin.countries.index')->name('countries.index');
                Route::livewire('/countries/create', 'pages::admin.countries.edit')->name('countries.create');
                Route::livewire('/countries/{country}', 'pages::admin.countries.edit')
                    ->whereNumber('country')->name('countries.edit');
                Route::livewire('/languages', 'pages::admin.languages')->name('languages');
            });
            Route::livewire('/logs', 'pages::admin.logs')
                ->middleware('can:'.DashboardPermission::ViewLogs->value)->name('logs');
        });
    });
});

Route::livewire('/health', 'pages::health');
