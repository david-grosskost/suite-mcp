<?php

namespace App\Providers;

use App\Support\SuiteCrm\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Before Passport declares its routes: Claude never uses this flow.
        Passport::$deviceCodeGrantEnabled = false;

        $this->app->bind(Settings::class, fn (): Settings => Settings::fromConfig());
    }

    public function boot(): void
    {
        // Passport's keys live in the data volume, next to the database.
        Passport::loadKeysFrom(Config::string('suitecrm.data_path'));

        // A lost token is soon useless; a person in use never signs in again,
        // the refresh token lasting as long as SuiteCRM's.
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::tokensCan([Registrar::OAUTH_SCOPE => 'Use SuiteCRM']);
        Passport::defaultScopes([Registrar::OAUTH_SCOPE]);
        Passport::authorizationView('authorize');

        $this->configureRateLimits();
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('mcp', fn (Request $request): Limit => Limit::perMinute(Config::integer('mcp.rate_limit'))
            ->by(self::userKey($request)));

        RateLimiter::for('oauth', fn (Request $request): Limit => $request->isMethod('POST')
            ? Limit::perMinute(Config::integer('mcp.register_rate_limit'))->by('register:'.$request->ip())
            : Limit::none());

        RateLimiter::for('sign-in', fn (Request $request): Limit => Limit::perMinute(30)->by('sign-in:'.$request->ip()));
    }

    private static function userKey(Request $request): string
    {
        $id = $request->user()?->getAuthIdentifier();

        return is_scalar($id) ? "mcp:user:{$id}" : 'mcp:ip:'.$request->ip();
    }
}
