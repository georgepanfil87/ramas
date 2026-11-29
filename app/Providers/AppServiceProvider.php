<?php

namespace App\Providers;

use App\Domain\Fx\BnrClient;
use App\Domain\Fx\HttpBnrClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // BNR rates over HTTPS; tests bind Tests\Fakes\FakeBnrClient instead (no network in tests).
        $this->app->bind(BnrClient::class, fn ($app) => new HttpBnrClient(
            $app->make(HttpFactory::class),
            config()->string('services.bnr.base_url'),
            config()->integer('services.bnr.timeout'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // In production every generated URL (email links included) is rooted at APP_URL,
        // never at whatever host or port a request claims to come from.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config()->string('app.url'));
            URL::forceScheme('https');
        }

        // SPA cookie sessions only: API tokens are not used, so Bearer headers are ignored
        // (otherwise Sanctum would query the non-existent personal_access_tokens table).
        Sanctum::getAccessTokenFromRequestUsing(fn (): ?string => null);

        $this->configureRateLimiting();
    }

    /**
     * Auth rate limits (M1 step 4): login 5/min per email+IP, register 3/min per IP,
     * password reset 3/min per email+IP (link request and reset each), verification resend 1/min per email.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by('login|'.self::emailKey($request).'|'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(3)
            ->by('register|'.$request->ip()));

        RateLimiter::for('password-forgot', fn (Request $request) => Limit::perMinute(3)
            ->by('password-forgot|'.self::emailKey($request).'|'.$request->ip()));

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)
            ->by('password-reset|'.self::emailKey($request).'|'.$request->ip()));

        RateLimiter::for('verification-resend', fn (Request $request) => Limit::perMinute(1)
            ->by('verification-resend|'.self::emailKey($request)));
    }

    private static function emailKey(Request $request): string
    {
        $email = $request->input('email');

        return is_string($email) ? Str::lower(trim($email)) : '';
    }
}
