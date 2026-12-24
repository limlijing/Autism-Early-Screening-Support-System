<?php

namespace App\Providers;

use App\Mail\Transports\BrevoApiTransport;
use App\Mail\Transports\GmailWebhookTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', function (array $config = []) {
            return new BrevoApiTransport((string) ($config['key'] ?? env('BREVO_API_KEY', '')));
        });

        Mail::extend('gmail_webhook', function (array $config = []) {
            return new GmailWebhookTransport(
                (string) ($config['url'] ?? env('GMAIL_WEBHOOK_URL', '')),
                (string) ($config['secret'] ?? env('GMAIL_WEBHOOK_SECRET', '')),
            );
        });
    }
}
