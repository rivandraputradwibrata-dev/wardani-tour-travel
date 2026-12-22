<?php

namespace App\Providers;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Google\GoogleExtendSocialite;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            \SocialiteProviders\Manager\Contracts\Helpers\ConfigRetrieverInterface::class,
            fn () => new \SocialiteProviders\Manager\Helpers\ConfigRetriever
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('enabled-users', fn ($app, $config) =>
            (new EloquentUserProvider($app['hash'], $config['model']))
                ->withQuery(fn ($query) => $query->loginEnabled())
        );

        \App\Models\Booking::observe(\App\Observers\BookingObserver::class);

        // Transport email khusus shared hosting: Brevo via API HTTPS (bukan SMTP).
        \Illuminate\Support\Facades\Mail::extend('brevo', function (array $config) {
            return new \App\Mail\Transports\BrevoApiTransport(
                apiKey: (string) ($config['key'] ?? config('services.brevo.key') ?? ''),
                endpoint: (string) ($config['endpoint'] ?? 'https://api.brevo.com/v3/smtp/email'),
                timeout: (int) ($config['timeout'] ?? 15),
            );
        });

        $socialiteWasCalled = new SocialiteWasCalled(
            $this->app,
            $this->app->make(\SocialiteProviders\Manager\Contracts\Helpers\ConfigRetrieverInterface::class)
        );

        (new GoogleExtendSocialite())->handle($socialiteWasCalled);
    }
}
