<?php

namespace App\Providers;

use App\Services\Sms\MessageServiceInterface;
use App\Services\Sms\SimulateSmsProvider;
use App\Services\Sms\TermiiSmsProvider;
use App\Services\Sms\TwilioSmsProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MessageServiceInterface::class, function ($app) {
            $provider = config('services.sms.provider');

            if ($provider === 'termii') {
                return new TermiiSmsProvider(
                    config('services.sms.termii.api_key'),
                    config('services.sms.termii.sender_id')
                );
            } elseif ($provider === 'twilio') {
                return new TwilioSmsProvider(
                    config('services.sms.twilio.account_sid'),
                    config('services.sms.twilio.auth_token'),
                    config('services.sms.twilio.from_number')
                );
            } elseif ($provider === 'simulate') {
                return new SimulateSmsProvider(
                    config('services.sms.simulate.success_rate', 0.9)
                );
            }

            throw new \Exception('Invalid SMS provider configured');
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function () {
            return Limit::perMinute(60)->by(request()->ip());
        });
    }
}
