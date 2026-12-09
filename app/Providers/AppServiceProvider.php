<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // Règle unique pour tous les mots de passe (inscription, création par un admin,
        // réinitialisation, changement depuis le profil).
        // 12 caractères minimum : une phrase de passe longue est plus robuste qu'un mot court complexe.
        // En production, on refuse aussi les mots de passe déjà apparus dans des fuites (Have I Been Pwned).
        Password::defaults(function () {
            $rule = Password::min(12)->max(255);

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Limite globale par adresse IP sur la connexion : bloque le « password spraying »
        // (un mot de passe essayé sur beaucoup de comptes différents).
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(20)->by('login|'.$request->ip());
        });

        // Formulaires publics sensibles : inscription, mot de passe oublié, réinitialisation.
        RateLimiter::for('auth-forms', function (Request $request) {
            return Limit::perMinute(5)->by('auth-forms|'.$request->ip());
        });

        // Actions sensibles du compte connecté (mot de passe, sessions).
        RateLimiter::for('account-security', function (Request $request) {
            return Limit::perMinute(6)->by('account|'.($request->user()?->id ?: $request->ip()));
        });
    }
}
