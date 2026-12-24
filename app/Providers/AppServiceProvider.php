<?php

namespace App\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Before Passport declares its routes: Claude never uses this flow.
        Passport::$deviceCodeGrantEnabled = false;
    }

    public function boot(): void
    {
        // Passport's keys live in the data volume, next to the database.
        Passport::loadKeysFrom(Config::string('suitecrm.data_path'));
    }
}
