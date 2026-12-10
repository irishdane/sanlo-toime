<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Passwords: at least 8 characters with both letters and numbers.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Online, always build https:// links.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
