<?php

namespace App\Modules\Matrimony\Enums;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';

    public function opposite(): self
    {
        return $this === self::Male ? self::Female : self::Male;
    }
}
