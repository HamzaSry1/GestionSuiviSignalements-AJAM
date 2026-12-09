<?php

namespace App\Providers;

use App\Contracts\SpreadsheetRepositoryInterface;
use App\Models\User;
use App\Repositories\EloquentSpreadsheetRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * @author Hamza SRAIDI
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Interface => implementation bindings (dependency inversion).
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        SpreadsheetRepositoryInterface::class => EloquentSpreadsheetRepository::class,
    ];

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
        Gate::define('access-admin', fn (User $user): bool => (bool) $user->is_admin);

        if ($this->app->isProduction()) {
            URL::forceHttps();
            // Never show stack traces to visitors in production, even if APP_DEBUG was left on.
            config(['app.debug' => false]);
        }

        Password::defaults(fn (): Password => Password::min(10)->letters()->mixedCase()->numbers());

        $this->configureRateLimiting();
    }

    /**
     * Limits against password guessing and request floods, per IP address and per account.
     */
    private function configureRateLimiting(): void
    {
        // On top of the 5 tries per e-mail address of LoginRequest: 20 tries a minute per IP address, whatever the e-mail.
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));

        // Registration and password reset forms.
        RateLimiter::for('auth-forms', fn (Request $request): array => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(30)->by($request->ip()),
        ]);

        // API used by the pages (autosave every 1.5 s at most): per account, or per IP address before sign-in.
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
    }
}
