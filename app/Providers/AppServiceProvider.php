<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Import\MediaResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MediaResolver::class);
        $this->app->singleton(\App\Services\PriceCalculator::class);
        // Furnizorul AI este opțional: fără cheie pe server, asistentul răspunde local din baza de cunoștințe.
        $this->app->bind(\App\Services\Assistant\Edors::class, function ($app) {
            $c = config('edoors.assistant');
            $provider = $c['provider'] === 'anthropic' && $c['api_key']
                ? new \App\Services\Assistant\AnthropicProvider($c['api_key'], $c['model'], $c['timeout']) : null;

            return new \App\Services\Assistant\Edors($app->make(\App\Services\Assistant\KnowledgeBase::class), $provider);
        });
    }

    public function boot(): void
    {
        // Toate verificările de permisiune trec prin rolul utilizatorului; conturile dezactivate nu pot nimic.
        Gate::before(fn (User $user, string $ability) => $user->allows($ability));

        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers());

        RateLimiter::for('cereri', fn (Request $r) => [Limit::perMinute(4)->by($r->ip()), Limit::perHour(20)->by($r->ip())]);
        RateLimiter::for('estimari', fn (Request $r) => [Limit::perMinute(40)->by($r->ip()), Limit::perHour(400)->by($r->ip())]);
        RateLimiter::for('asistent', fn (Request $r) => [Limit::perMinute(10)->by($r->ip()), Limit::perHour(80)->by($r->ip())]);
        RateLimiter::for('autentificare', fn (Request $r) => [Limit::perMinute(5)->by($r->ip().'|'.mb_strtolower((string) $r->input('email'))), Limit::perMinute(20)->by($r->ip())]);
        RateLimiter::for('mfa', fn (Request $r) => Limit::perMinute(6)->by('mfa|'.($r->session()->get('mfa.user') ?? $r->user()?->id ?? $r->ip())));
    }
}
