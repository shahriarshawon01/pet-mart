<?php

namespace App\Providers;

use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Support\PhoneNumber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsSender::class, LogSmsSender::class);
    }

    public function boot(): void
    {
        // Login and code routes are limited per phone number (stops guessing) and, more loosely, per IP:
        // many people in Bangladesh share one mobile-network IP, so a tight IP-only limit would lock them out.
        RateLimiter::for('otp', fn (Request $request) => $this->phoneLimits($request, perPhone: 5, perIp: 30));
        RateLimiter::for('auth', fn (Request $request) => $this->phoneLimits($request, perPhone: 10, perIp: 60));
    }

    /** @return Limit[] */
    private function phoneLimits(Request $request, int $perPhone, int $perIp): array
    {
        $tooMany = fn () => response()->json([
            'status' => false,
            'message' => 'Too many tries. Please wait a minute and try again.',
        ], 429);

        $limits = [Limit::perMinute($perIp)->by('ip:'.$request->ip())->response($tooMany)];
        $phone = PhoneNumber::normalize((string) $request->input('phone'));
        if ($phone !== '') {
            $limits[] = Limit::perMinute($perPhone)->by('phone:'.$phone)->response($tooMany);
        }

        return $limits;
    }
}
