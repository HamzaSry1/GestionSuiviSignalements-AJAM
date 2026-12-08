<?php

namespace App\Providers;

use App\Contracts\SpreadsheetRepositoryInterface;
use App\Models\User;
use App\Repositories\EloquentSpreadsheetRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
    }
}
