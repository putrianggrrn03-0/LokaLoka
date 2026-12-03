<?php

namespace App\Support;

class Money
{
    public static function rp(int|float|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
