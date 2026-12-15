<?php

namespace App\Providers;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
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
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols();
        });

        Livewire::listen('mount', function (): void {
            $locale = Auth::user()?->locale;
            if (in_array($locale, ['ms', 'en'], true)) {
                App::setLocale($locale);
            }
        });

        Livewire::listen('hydrate', function (): void {
            $locale = Auth::user()?->locale;
            if (in_array($locale, ['ms', 'en'], true)) {
                App::setLocale($locale);
            }
        });
    }
}
