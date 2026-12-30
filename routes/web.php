<?php

use App\Enums\DashboardPermission;
use App\Http\Controllers\AccountLinkController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\GrantController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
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

    Route::get('/link', [AccountLinkController::class, 'create'])->name('link.create');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::delete('/link', [AccountLinkController::class, 'destroy'])->name('link.destroy');

    Route::middleware('throttle:accounts')->group(function (): void {
        Route::post('/link', [AccountLinkController::class, 'store'])->name('link.store');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    });

    // Every other page needs a linked player.
    Route::middleware('linked')->group(function (): void {
        Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');
        Route::livewire('/accounts', 'pages::accounts.index')->name('accounts.index');
        Route::livewire('/accounts/{account}', 'pages::accounts.show')->whereNumber('account')->name('accounts.show');

        Route::get('/grants', [GrantController::class, 'index'])
            ->middleware('can:'.DashboardPermission::ViewGrants->value)->name('grants.index');
        Route::middleware('can:'.DashboardPermission::ManageGrants->value)->group(function (): void {
            Route::post('/grants', [GrantController::class, 'store'])->name('grants.store');
            Route::delete('/grants/{grant}', [GrantController::class, 'destroy'])->whereNumber('grant')->name('grants.destroy');
        });
    });
});

Route::livewire('/health', 'pages::health');
