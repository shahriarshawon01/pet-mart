<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An 11-digit Bangladesh mobile number: 01XXXXXXXXX (operator 3-9), with an optional
 * +88 / 88 country code. Use it on every phone field, so all forms accept the same thing.
 */
class BdMobile implements ValidationRule
{
    public const MESSAGE = 'Enter an 11-digit mobile number, e.g. 01712345678.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNumber::isElevenDigit($value)) {
            $fail(self::MESSAGE);
        }
    }
}
