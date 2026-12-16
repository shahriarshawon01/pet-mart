<?php

namespace App\Modules\Matrimony\Enums;

enum MaritalStatus: string
{
    case NeverMarried = 'never_married';
    case Divorced = 'divorced';
    case Widowed = 'widowed';
    case Separated = 'separated';
    case Annulled = 'annulled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
