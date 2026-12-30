<?php

namespace App\Providers;

use App\Enums\DashboardRole;
use App\Http\Middleware\EnsurePlayerIsLinked;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Blaze\Blaze;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Blaze::optimize()->in(resource_path('views/components'));

        // Livewire repeats only the middleware it knows when an open page updates itself.
        Livewire::addPersistentMiddleware([AuthenticateSession::class, EnsurePlayerIsLinked::class]);

        Gate::before(fn (User $user): ?bool => $user->hasRole(DashboardRole::Superadmin) ? true : null);

        // Limits account changes per user, or per IP address for guests. LoginRequest limits login attempts.
        RateLimiter::for('accounts', fn (Request $request): Limit => Limit::perMinute(6)->by($request->user()->uuid ?? $request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
