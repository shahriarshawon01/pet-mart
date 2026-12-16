<?php

namespace App\Support;

final class PhoneNumber
{
    public const PATTERN = '/^\+8801[3-9]\d{8}$/';

    public static function normalize(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '88')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0' . $digits;
        }

        return strlen($digits) === 11 ? '+88' . $digits : $digits;
    }

    /**
     * Strict check on what a person typed: an 11-digit Bangladesh mobile number (01XXXXXXXXX),
     * optionally with the +88 / 88 country code, spaces or dashes. A 10-digit number is refused.
     */
    public static function isElevenDigit(?string $phone): bool
    {
        $digits = preg_replace('/[\s\-]/', '', (string) $phone);
        if (str_starts_with($digits, '+88')) {
            $digits = substr($digits, 3);
        } elseif (strlen($digits) === 13 && str_starts_with($digits, '88')) {
            $digits = substr($digits, 2);
        }

        return (bool) preg_match('/^01[3-9]\d{8}$/', $digits);
    }

    /** The 11-digit local form, 01XXXXXXXXX, for numbers that are not account logins. */
    public static function local(?string $phone): string
    {
        $canonical = self::normalize($phone);

        return str_starts_with($canonical, '+88') ? substr($canonical, 3) : $canonical;
    }

    public static function isValid(?string $phone): bool
    {
        return (bool) preg_match(self::PATTERN, self::normalize($phone));
    }

    public static function variants(?string $phone): array
    {
        $canonical = self::normalize($phone);
        $local = str_starts_with($canonical, '+88') ? substr($canonical, 3) : $canonical;

        return array_values(array_unique([$canonical, $local, '88' . $local]));
    }
}
