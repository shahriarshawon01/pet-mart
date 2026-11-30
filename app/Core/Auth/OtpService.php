<?php

namespace App\Core\Auth;

use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * One-time codes by SMS. Codes are stored hashed in the cache, expire, allow a few attempts,
 * and cannot be re-sent more often than once a minute per phone and purpose.
 */
class OtpService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    public function __construct(private SmsSender $sms) {}

    /** Returns false when a code was sent too recently. */
    public function send(string $phone, string $purpose, string $messageTemplate): bool
    {
        if (! Cache::add($this->key('cooldown', $phone, $purpose), 1, self::RESEND_SECONDS)) {
            return false;
        }

        $code = $this->fixedCode() ?? (string) random_int(100000, 999999);
        Cache::put($this->key('code', $phone, $purpose), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::TTL_MINUTES));

        $this->sms->send($phone, strtr($messageTemplate, ['{code}' => $code, '{minutes}' => (string) self::TTL_MINUTES]));

        return true;
    }

    /**
     * Development convenience: OTP_FIXED_CODE in .env makes every code the same, but only when APP_ENV=local.
     * Ignored in every other environment (production, staging, testing), even if the variable is set.
     */
    private function fixedCode(): ?string
    {
        $code = (string) config('platform.otp_fixed_code');

        return app()->environment('local') && preg_match('/^\d{6}$/', $code) ? $code : null;
    }

    public function verify(string $phone, string $purpose, string $code): bool
    {
        $key = $this->key('code', $phone, $purpose);
        $entry = Cache::get($key);
        if (! $entry) {
            return false;
        }

        if (! Hash::check($code, $entry['hash'])) {
            $entry['attempts']++;
            $entry['attempts'] >= self::MAX_ATTEMPTS
                ? Cache::forget($key)
                : Cache::put($key, $entry, now()->addMinutes(self::TTL_MINUTES));

            return false;
        }

        Cache::forget($key);

        return true;
    }

    private function key(string $kind, string $phone, string $purpose): string
    {
        return "otp:{$kind}:{$purpose}:".hash('sha256', $phone);
    }
}
