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
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Configuration générale de l'application, exécutée au démarrage de chaque requête.
 *
 * - Liaisons interface => implémentation (inversion des dépendances).
 * - Droit « access-admin », réservé aux administrateurs.
 * - HTTPS forcé et erreurs détaillées masquées en production.
 * - Règles des mots de passe et limites de requêtes.
 *
 * @author Hamza SRAIDI
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Liaisons interface => implémentation : quand une classe demande l'interface, Laravel fournit l'implémentation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        SpreadsheetRepositoryInterface::class => EloquentSpreadsheetRepository::class,
    ];

    /**
     * Enregistre les services dans le conteneur de Laravel.
     */
    public function register(): void
    {
        //
    }

    /**
     * Configure l'application une fois tous les services enregistrés.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => (bool) $user->is_admin);

        if ($this->app->isProduction()) {
            URL::forceHttps();
            // En production, ne jamais montrer le détail des erreurs aux visiteurs, même si APP_DEBUG est resté activé.
            config(['app.debug' => false]);
            // En production, toujours servir les fichiers compilés (npm run build), même si un fichier
            // public/hot laissé par « npm run dev » traîne : sinon les pages chargeraient leurs scripts
            // depuis un serveur de développement et la politique de sécurité serait assouplie.
            Vite::useHotFile(storage_path('framework/vite.hot'));
        }

        Password::defaults(fn (): Password => Password::min(10)->letters()->mixedCase()->numbers());

        $this->configureRateLimiting();
    }

    /**
     * Limites contre la recherche de mots de passe par essais et contre l'envoi massif de requêtes,
     * par adresse IP et par compte.
     */
    private function configureRateLimiting(): void
    {
        // En plus des 5 essais par adresse e-mail de LoginRequest : 20 essais par minute et par adresse IP, quel que soit l'e-mail.
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));

        // Formulaires d'inscription et de réinitialisation du mot de passe.
        RateLimiter::for('auth-forms', fn (Request $request): array => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(30)->by($request->ip()),
        ]);

        // API utilisée par les pages (enregistrement automatique au plus toutes les 1,5 s) : par compte, ou par adresse IP avant connexion.
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
    }
}
