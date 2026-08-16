<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Modules\User\Models\User;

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
        $this->configureRateLimiting();
        $this->configureAuthorization();
    }

    /**
     * Abilities that guard resources without an Eloquent model behind them.
     */
    protected function configureAuthorization(): void
    {
        // The business log exposes order and customer identifiers, and it can be
        // wiped from the panel, so reading it stays an operator-only ability.
        Gate::define('view-business-logs', fn (User $user): bool => $user->isAdmin());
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

    /**
     * Named limiters for sensitive API routes (used via throttle:{name}).
     */
    protected function configureRateLimiting(): void
    {
        // Checkout creates orders + locks inventory — tighter, keyed by buyer.
        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(10)->by(
                (string) ($request->user()?->getAuthIdentifier() ?: $request->ip())
            );
        });

        // Public webhook: IP-only. Caps HMAC guessing / flood before signature work pays off.
        RateLimiter::for('payment-webhook', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
